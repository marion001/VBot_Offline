"""Lightweight Google Cloud Service Account OAuth2 JWT token provider for aiohttp REST calls.

Eliminates heavy `google-cloud-texttospeech` / `grpcio` / `protobuf` (~12-25 MB RAM & ~3s boot)
while reusing the exact same service_account JSON credentials file.
"""
import asyncio
import base64
import json
import os
import time

_DEFAULT_TOKEN_URI = "https://oauth2.googleapis.com/token"
_DEFAULT_SCOPE = "https://www.googleapis.com/auth/cloud-platform"


def _b64url(data):
    return base64.urlsafe_b64encode(data).rstrip(b"=").decode("ascii")


class ServiceAccountRestAuth:
    def __init__(self, cred_path, scope=_DEFAULT_SCOPE):
        self.cred_path = str(cred_path or "")
        self.scope = scope
        if not self.cred_path or not os.path.isfile(self.cred_path):
            raise FileNotFoundError(f"Không tìm thấy tệp Google credentials: {self.cred_path}")
        with open(self.cred_path, "r", encoding="utf-8-sig") as f:
            info = json.load(f)
        if not isinstance(info, dict) or info.get("type") != "service_account":
            raise ValueError("Credentials JSON không phải loại service_account")
        self.client_email = str(info.get("client_email") or "").strip()
        self.private_key_pem = str(info.get("private_key") or "").strip()
        self.private_key_id = str(info.get("private_key_id") or "").strip()
        self.token_uri = str(info.get("token_uri") or _DEFAULT_TOKEN_URI).strip() or _DEFAULT_TOKEN_URI
        self.project_id = str(info.get("project_id") or "").strip()
        self.quota_project_id = str(info.get("quota_project_id") or "").strip()
        if not self.client_email or not self.private_key_pem:
            raise ValueError("Thiếu client_email hoặc private_key trong Google credentials JSON")

        self._private_key = None
        self._token = None
        self._expires_at = 0.0
        self._lock = None

    def _load_key(self):
        if self._private_key is not None:
            return self._private_key
        from cryptography.hazmat.primitives import serialization
        self._private_key = serialization.load_pem_private_key(
            self.private_key_pem.encode("utf-8"),
            password=None,
        )
        return self._private_key

    def _build_jwt(self):
        from cryptography.hazmat.primitives import hashes
        from cryptography.hazmat.primitives.asymmetric import padding

        now = int(time.time())
        header = {"alg": "RS256", "typ": "JWT"}
        if self.private_key_id:
            header["kid"] = self.private_key_id
        payload = {
            "iss": self.client_email,
            "scope": self.scope,
            "aud": self.token_uri,
            "iat": now,
            "exp": now + 3600,
        }
        signing_input = (
            _b64url(json.dumps(header, separators=(",", ":")).encode("utf-8"))
            + "."
            + _b64url(json.dumps(payload, separators=(",", ":")).encode("utf-8"))
        ).encode("ascii")
        key = self._load_key()
        sig = key.sign(signing_input, padding.PKCS1v15(), hashes.SHA256())
        return signing_input.decode("ascii") + "." + _b64url(sig)

    def invalidate(self):
        self._token = None
        self._expires_at = 0.0

    async def get_access_token(self, session, timeout=None, force_refresh=False):
        now = time.monotonic()
        if not force_refresh and self._token and now < self._expires_at - 180.0:
            return self._token
        if self._lock is None:
            self._lock = asyncio.Lock()
        async with self._lock:
            now = time.monotonic()
            if not force_refresh and self._token and now < self._expires_at - 180.0:
                return self._token
            assertion = await asyncio.to_thread(self._build_jwt)
            form = {
                "grant_type": "urn:ietf:params:oauth:grant-type:jwt-bearer",
                "assertion": assertion,
            }
            async with session.post(self.token_uri, data=form, timeout=timeout) as resp:
                resp.raise_for_status()
                data = await resp.json(content_type=None)
            token = data.get("access_token") if isinstance(data, dict) else None
            if not token:
                raise RuntimeError(f"Google OAuth2 không trả access_token: {data}")
            expires_in = float(data.get("expires_in", 3600))
            self._token = str(token)
            self._expires_at = time.monotonic() + max(120.0, expires_in)
            return self._token

    def auth_headers(self, token):
        headers = {"Authorization": f"Bearer {token}"}
        if self.quota_project_id:
            headers["x-goog-user-project"] = self.quota_project_id
        return headers
