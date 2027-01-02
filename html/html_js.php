<?php
#Code By: Vũ Tuyển
#Designed by: BootstrapMade
#GitHub VBot: https://github.com/marion001/VBot_Offline.git
#Facebook Group: https://www.facebook.com/groups/1148385343358824
#Facebook: https://www.facebook.com/TWFyaW9uMDAx
#Email: VBot.Assistant@gmail.com

include_once 'Configuration.php';
$URL_Address = dirname($Current_URL);
$parsedUrl = parse_url($Github_Repo_Vbot);
$pathParts = explode('/', trim($parsedUrl['path'], '/'));
$git_username = $pathParts[0];
$git_repository = $pathParts[1];
?>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
<?php
$webui_page_name = basename($_SERVER['PHP_SELF'] ?? '');
$webui_datatable_pages = ['index.php', 'Log_TTS.php', 'Log_pycache.php'];
$webui_media_pages = ['index.php'];
$webui_backup_pages = ['Config.php', '_Program.php', '_Dashboard.php', 'Update.php'];
$webui_password_pages = ['Login.php', 'Users_Profile.php'];
if (in_array($webui_page_name, $webui_datatable_pages, true)) {
    echo '<script src="assets/vendor/simple-datatables/simple-datatables.js?v='
        .htmlspecialchars((string)$Cache_UI_Ver, ENT_QUOTES, 'UTF-8')
        .'"></script>';
}
?>
<script src="assets/vendor/jquery/jquery-3.5.1.min.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
<?php
if (in_array($webui_page_name, $webui_media_pages, true)) {
    echo '<script src="assets/vendor/hls/hls.js?v='
        .htmlspecialchars((string)$Cache_UI_Ver, ENT_QUOTES, 'UTF-8')
        .'"></script>';
}
?>
<script src="assets/js/main.js?v=<?php echo $Cache_UI_Ver; ?>"></script>
<script src="assets/js/VBot.js?v=<?php echo $Cache_UI_Ver; ?>&m=<?php echo (int)@filemtime(__DIR__ . '/assets/js/VBot.js'); ?>"></script>
<?php
if (in_array($webui_page_name, ['_Program.php', '_Dashboard.php', 'Update.php'], true)) {
    echo '<script src="assets/js/webui-gcloud.js?v='
        .htmlspecialchars((string)$Cache_UI_Ver, ENT_QUOTES, 'UTF-8')
        .'"></script>';
}
?>
<script>
    function vbotEscapeHtml(value) {
        return String(value == null ? '' : value).replace(/[&<>"']/g, function(character) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[character];
        });
    }

    function vbotEncodeInlineValue(value) {
        return encodeURIComponent(String(value == null ? '' : value)).replace(/'/g, '%27');
    }

    function vbotInlineHandler(functionName, args) {
        var safeName = /^[A-Za-z_$][\w$]*$/.test(functionName) ? functionName : '';
        var serializedArgs = (Array.isArray(args) ? args : []).map(function(value) {
            return value === null ? 'null' : JSON.stringify(value == null ? '' : String(value));
        });
        return vbotEscapeHtml(safeName + '(' + serializedArgs.join(',') + ')');
    }

    function vbotCreateXhr(timeoutMs) {
        var xhr = new window.XMLHttpRequest();
        xhr.timeout = Number(timeoutMs) > 0 ? Number(timeoutMs) : 90000;
        xhr.addEventListener('timeout', function() {
            if (typeof loading === 'function') loading('hide');
            if (typeof show_message_text === 'function') {
                show_message_text('Yêu cầu đã quá thời gian chờ, vui lòng thử lại.');
            }
        });
        return xhr;
    }

    function vbotFetchWithTimeout(resource, options, timeoutMs) {
        var controller = new AbortController();
        var requestOptions = Object.assign({}, options || {}, {signal: controller.signal});
        var timeout = Number(timeoutMs) > 0 ? Number(timeoutMs) : 30000;
        var timeoutId = window.setTimeout(function() { controller.abort(); }, timeout);
        return window.fetch(resource, requestOptions).finally(function() {
            window.clearTimeout(timeoutId);
        });
    }

    function vbotSafeHttpUrl(value) {
        try {
            var parsed = new URL(String(value || ''), document.baseURI);
            return (parsed.protocol === 'http:' || parsed.protocol === 'https:') ? parsed.href : '';
        } catch (error) {
            return '';
        }
    }

    //Xóa File theo path
	function deleteFile(filePath, langg = "No") {
		var fileName = filePath.substring(filePath.lastIndexOf('/') + 1);
		if (!confirm("Bạn có chắc chắn muốn xóa file: '" + fileName + "' này không?")) {
			return;
		}
		loading("show");
		var xhr = vbotCreateXhr();
		xhr.open('POST', 'includes/php_ajax/Del_file_path.php', true);
		xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
		xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
		xhr.onload = function() {
			loading("hide");
			try {
				var response = null;
				try {
					response = JSON.parse(xhr.responseText);
				} catch (parseErr) {
					response = null;
				}
				if (xhr.status !== 200) {
					var errMsg = (response && response.message) ? response.message : ("Lỗi HTTP: " + xhr.status);
					throw new Error(errMsg);
				}
				if (!response) {
					throw new Error("Phản hồi máy chủ không hợp lệ.");
				}
				if (response.status === 'success') {
					showMessagePHP(response.message, 3);
				} else {
					show_message("<center>" + response.message + "</center>");
				}
				//MAP xử lý langg
				var actions = {
					vi: function() { loadConfigHotword("vi"); },
					eng: function() { loadConfigHotword("eng"); },
					snowboy: function() { loadConfigHotword("snowboy"); },
					microwakeword: function() { loadConfigHotword("microwakeword"); },
					wakeup_reply: function() { loadWakeupReply('<?php echo addslashes($VBot_Offline); ?>'); },
					scan_Music_Local: function() { list_audio_show_path('scan_Music_Local'); },
					scan_Audio_Startup: function() { list_audio_show_path('scan_Audio_Startup'); },
					Vbot_Backup_Program: function() {
						if (document.getElementById("show_all_file_folder_Backup_Program")) {
							show_all_file_in_directory('<?php echo $HTML_VBot_Offline . '/' . $Backup_Dir_Save_VBot; ?>', 'Tệp Sao Lưu Chương Trình Trên Hệ Thống', 'show_all_file_folder_Backup_Program');
						} else if (document.getElementById("show_all_file_folder_Backup_web_interface")) {
							show_all_file_in_directory('<?php echo $HTML_VBot_Offline . '/' . $Backup_Dir_Save_Web; ?>', 'Tệp Sao Lưu Giao Diện Trên Hệ Thống', 'show_all_file_folder_Backup_web_interface');
						}
					},
					media_player_search: function() {
						if (document.getElementById("local-tab")) {
							media_player_search();
						} else if (document.getElementById("select_cache_media")) {
							media_player_search("Local");
						}
					}
				};
				if (actions[langg]) {
					actions[langg]();
				}
			} catch (error) {
				show_message("<center>Lỗi xử lý: " + error.message + "</center>");
			}
		};
		xhr.onerror = function() {
			loading("hide");
			show_message("<center>Lỗi kết nối khi xóa file.</center>");
		};
		xhr.send('filePath=' + encodeURIComponent(filePath));
	}

    //Hàm tải xuống file theo đường dẫn
    async function downloadFile(filePath) {
        const requestedPath = typeof filePath === 'string' ? filePath.trim() : '';
        if (!requestedPath) {
            showMessagePHP('Không có đường dẫn tệp để tải xuống', 3);
            return;
        }

        if (/^https?:\/\//i.test(requestedPath)) {
            const externalLink = document.createElement('a');
            externalLink.href = requestedPath;
            externalLink.target = '_blank';
            externalLink.rel = 'noopener noreferrer';
            document.body.appendChild(externalLink);
            externalLink.click();
            externalLink.remove();
            return;
        }

        const endpoint = 'includes/php_ajax/Download_file_path.php?file=' + encodeURIComponent(requestedPath);
        const endLoading = typeof window.vbotBeginLoading==='function'?window.vbotBeginLoading():()=>{};
        try {
            const checkResponse = await vbotFetchWithTimeout(endpoint + '&check=1', {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store'
            });
            let checkData = null;
            try {
                checkData = await checkResponse.json();
            } catch (error) {}
            if (!checkResponse.ok || !checkData || !checkData.success) {
                const message = checkData && checkData.message
                    ? checkData.message
                    : 'Không tìm thấy tệp hoặc tệp không được phép tải xuống';
                showMessagePHP(message, 4);
                return;
            }

            const link = document.createElement('a');
            link.href = endpoint;
            link.download = checkData.file_name || requestedPath.replace(/\\/g, '/').split('/').pop() || 'download';
            link.style.display = 'none';
            document.body.appendChild(link);
            link.click();
            link.remove();
        } catch (error) {
            showMessagePHP('Không thể kiểm tra tệp tải xuống: ' + error.message, 4);
        } finally {
            endLoading();
        }
    }

<?php if (in_array($webui_page_name, $webui_backup_pages, true)) { ?>
    //Hiển thị tất cả các file có trong thư mục show ra tên file, đường dẫn, thời gian tạo, kích thước tệp
    function show_all_file_in_directory(directory_path, source_backup, resultDiv_Id) {
        loading("show");
        var xhr = vbotCreateXhr();
        var url = 'includes/php_ajax/Show_file_path.php?show_all_file&directory_path=' + encodeURIComponent(directory_path);
        xhr.open('GET', url, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === XMLHttpRequest.DONE) {
                if (xhr.status === 200) {
                    loading("hide");
                    var response = JSON.parse(xhr.responseText);
                    var resultDiv_show_all_File = document.getElementById(resultDiv_Id);
                    if (!resultDiv_show_all_File) {
                        showMessagePHP('Không tìm thấy phần tử có id là: ' + resultDiv_Id + ' để hiển thị kết quả.');
                        return;
                    }
                    if (response.success && response.data !== null && typeof response.data !== 'undefined') {
                        showMessageText(response.message);
                        var table = '<table class="table table-bordered border-primary">';
                        table += '<tr><th colspan="5" class="text-primary" style="text-align: center; vertical-align: middle;">' + vbotEscapeHtml(source_backup) + '</th></tr>';
                        table += '<tr><th style="text-align: center; vertical-align: middle;">STT</th><th style="text-align: center; vertical-align: middle;">Tên tệp</th><th style="text-align: center; vertical-align: middle;">Thời gian tạo</th><th style="text-align: center; vertical-align: middle;">Kích thước</th><th style="text-align: center; vertical-align: middle;">Hành động</th></tr>';
                        response.data.forEach(function(file, index) {
                            var fileName = String(file.name || '');
                            var filePath = String(file.path || '');
                            var safeName = vbotEscapeHtml(fileName);
                            var safePath = vbotEscapeHtml(filePath);
                            var encodedName = vbotEncodeInlineValue(fileName);
                            var encodedPath = vbotEncodeInlineValue(filePath);
                            table += '<tr>';
                            table += '<td style="text-align: center; vertical-align: middle;">' + (index + 1) + '</td>';
                            table += '<td style="text-align: center; vertical-align: middle;">' + safeName + '</td>';
                            table += '<td style="text-align: center; vertical-align: middle;">' + vbotEscapeHtml(file.created_at) + '</td>';
                            table += '<td style="text-align: center; vertical-align: middle;">' + vbotEscapeHtml(file.size) + '</td>';
                            table += '<td style="text-align: center; vertical-align: middle;">';
                            table += '<form method="POST" action=""><input type="hidden" name="csrf_token" value="' + vbotEscapeHtml(window.VBOT_CSRF_TOKEN || '') + '"><button type="submit" onclick="return confirmRestore(\'Bạn có chắc chắn muốn khôi phục dữ liệu từ bản sao lưu trên hệ thống: \'+decodeURIComponent(\'' + encodedName + '\'))" name="Restore_Backup" value="' + safePath + '" class="btn btn-primary" title="Khôi phục dữ liệu: ' + safeName + '"><i class="bi bi-arrow-counterclockwise"></i></button> </form> ';
                            table += ' <button type="button" class="btn btn-success" title="Xem cấu trúc bên trong tệp: ' + safeName + '" onclick="read_file_backup(decodeURIComponent(\'' + encodedPath + '\'))"><i class="bi bi-eye"></i></button> ';
                            table += ' <button type="button" class="btn btn-warning" title="Tải xuống file: ' + safeName + '" onclick="downloadFile(decodeURIComponent(\'' + encodedPath + '\'))"><i class="bi bi-download"></i></button> ';
                            table += ' <button type="button" class="btn btn-danger" onclick="deleteFile(decodeURIComponent(\'' + encodedPath + '\'), \'Vbot_Backup_Program\')"><i class="bi bi-trash"></i></button></td>';
                            table += '</tr>';
                        });
                        table += '</table>';
                        resultDiv_show_all_File.innerHTML = table;
                    } else {
                        show_message_text(response.message);
                    }
                } else {
                    loading("hide");
                    show_message('Có lỗi xảy ra: ' + xhr.status);
                }
            }
        };
        xhr.send();
    }

<?php } ?>
    // Tô màu cú pháp là tùy chọn: nội dung vẫn phải hiển thị nếu Prism chưa được nạp.
    function vbotHighlightElement(element) {
        if (element && window.Prism && typeof window.Prism.highlightElement === 'function') {
            window.Prism.highlightElement(element);
        }
    }
    //Đọc dữ liệu file theo path
    function read_loadFile(path) {
        const endLoading = typeof window.vbotBeginLoading==='function'?window.vbotBeginLoading():()=>{};
        var url = 'includes/php_ajax/Show_file_path.php?read_file_path&file=' + encodeURIComponent(path);
        var xhr = vbotCreateXhr();
        xhr.open('GET', url);
        xhr.addEventListener('loadend', endLoading);
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    var messageElement = document.getElementById('message_LoadConfigJson');
                    if (messageElement) messageElement.textContent = response.message || '';
                    var codeElement = document.getElementById('code_config');
                    if (response.success) {
                        if (typeof response.data === 'object') {
                            codeElement.textContent = JSON.stringify(response.data, null, 2);
                            codeElement.className = 'language-json';
                            vbotHighlightElement(codeElement);
                        } else {
                            codeElement.textContent = response.data;
                            codeElement.className = 'language-txt';
                        }
                    } else {
                        if (codeElement) codeElement.textContent = '';
                        show_message(response.message || 'Không có dữ liệu');
                    }
                } catch (e) {
                    show_message('Lỗi xử lý dữ liệu: ' + e);
                }
            } else {
                try {
                    var errorResponse = JSON.parse(xhr.responseText);
                    show_message(errorResponse.message || ('Lỗi tải dữ liệu: ' + xhr.status));
                } catch (e) {
                    show_message('Lỗi tải dữ liệu: ' + xhr.status);
                }
            }
        };
        xhr.onerror = function() {
            show_message("Lỗi kết nối");
        };
        xhr.send();
    }

<?php if (in_array($webui_page_name, $webui_backup_pages, true)) { ?>
    //Đọc dữ liệu cấu trúc bên trong file backup theo path
    function read_file_backup(path_backup_file) {
        loading('show');
        var url = 'includes/php_ajax/Show_file_path.php?read_file_backup&file=' + encodeURIComponent(path_backup_file);
        var xhr = vbotCreateXhr();
        xhr.open('GET', url);
        xhr.onload = function() {
            if (xhr.status === 200) {
                var fileName = path_backup_file.split('/').pop();
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        loading('hide');
                        var table = '<table class="table table-bordered border-primary">';
                        table += '<tr><th colspan="3"  class="text-success"><center>Cấu Trúc Tệp: ' + vbotEscapeHtml(fileName) + '</center></th></tr>';
                        table += '<tr><th><center>STT</center></th><th><center>Tên tệp</center></th><th><center>Hành động</center></th></tr>';
                        response.data.forEach(function(file, index) {
                            var memberName = String(file || '');
                            var encodedBackupPath = vbotEncodeInlineValue(path_backup_file);
                            var encodedMemberName = vbotEncodeInlineValue(memberName);
                            table += '<tr>';
                            table += '<td style="text-align: center; vertical-align: middle;">' + (index + 1) + '</td>';
                            table += '<td style="vertical-align: middle;"><font color=blue>' + vbotEscapeHtml(memberName) + '</font></td>';
                            table += '<td style="text-align: center; vertical-align: middle;">';
                            table += '<button type="button" class="btn btn-success" onclick="read_files_in_backup(decodeURIComponent(\'' + encodedBackupPath + '\'), decodeURIComponent(\'' + encodedMemberName + '\'))" title="Xem nội dung tệp tin: ' + vbotEscapeHtml(memberName) + '"><i class="bi bi-eye"></i> Xem</button>';
                            table += '</td>';
                            table += '</tr>';
                        });
                        table += '</table>';
                        if (document.getElementById('show_all_file_folder_Backup_Program')) {
                            document.getElementById('show_all_file_folder_Backup_Program').innerHTML = table;
                        } else if (document.getElementById('show_all_file_folder_Backup_web_interface')) {
                            document.getElementById('show_all_file_folder_Backup_web_interface').innerHTML = table;
                        }
                    } else {
                        loading('hide');
                        show_message_text(response.message);
                    }
                } catch (e) {
                    loading('hide');
                    show_message('Lỗi xử lý dữ liệu: ' + e.message);
                }
            } else {
                loading('hide');
                show_message('Lỗi tải dữ liệu: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            show_message("Lỗi kết nối. Vui lòng thử lại sau.");
        };
        xhr.send();
    }

    //Đọc dữ liệu cấu trúc bên trong file backup theo path
    function read_files_in_backup(file_path, file_name) {
        loading('show');
        var url = 'includes/php_ajax/Show_file_path.php?read_files_in_backup&file_path=' + encodeURIComponent(file_path) + '&file_name=' + encodeURIComponent(file_name);
        var xhr = vbotCreateXhr();
        xhr.open('GET', url);
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        loading('hide');
                        if (file_name.endsWith('.json')) {
                            document.getElementById('modal-body-content').textContent = JSON.stringify(response.data, null, 2);
                        } else {
                            var fileContent = response.data.replace(/\\r/g, '').replace(/\\n/g, '\n');
                            var modalContentElement = document.getElementById('modal-body-content');
                            modalContentElement.textContent = fileContent;
                            modalContentElement.className = 'language-yaml';
                            vbotHighlightElement(modalContentElement);
                        }
                        $('#responseModal_read_files_in_backup').modal('show');
                    } else {
                        loading('hide');
                        show_message(response.message);
                    }
                } catch (e) {
                    loading('hide');
                    show_message('Lỗi xử lý dữ liệu: ' + e.message);
                }
            } else {
                loading('hide');
                show_message('Lỗi tải dữ liệu: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            show_message("Lỗi kết nối. Vui lòng thử lại sau.");
        };
        xhr.send();
    }

<?php } ?>
<?php if (in_array($webui_page_name, $webui_password_pages, true)) { ?>
    //tìm lại mật khẩu WebUI
    function forgotPassword() {
        loading("show");
        var email = document.getElementById("forgotPassword_email").value;
        if (/\s/.test(email)) {
            show_message('Email không được phép chứa khoảng trống hoặc dấu cách!');
            loading("hide");
            return false;
        }
        var xhr = vbotCreateXhr();
<?php if ($webui_page_name === 'Users_Profile.php') { ?>
        var forgotEndpoint = 'Users_Profile.php';
        xhr.open("POST", "Users_Profile.php", true);
<?php } else { ?>
        var forgotEndpoint = 'Login.php';
        xhr.open("POST", "Login.php", true);
<?php } ?>
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
        xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
        xhr.onreadystatechange = function() {
            loading("hide");
            if (xhr.readyState === 4 && xhr.status === 200) {
                var response = JSON.parse(xhr.responseText);
                if (response.success) {
                    show_message("Thành công, mật khẩu của bạn là: <b>" + response.message + "</b>");
                } else {
                    show_message("Lỗi: " + response.message + "<hr/>- Bạn có thể thay đổi/tìm lại mật khẩu thủ công bằng cách truy cập giá trị <b>Config.json->contact_info->user_login->user_password</b>");
                }
            }
        };
        var forgotAction = forgotEndpoint === 'Users_Profile.php' ? 'profile_forgot_password=1' : 'forgot_password=1';
        xhr.send(forgotAction + "&mail=" + encodeURIComponent(email));
    }

<?php } ?>
<?php if ($webui_page_name === 'Lib_pip.php') { ?>
    //Gửi lệnh và thự thi, lệnh được encode dưới dạng base64
    function VBot_Command(b64_encode) {
        if (!confirm("Bạn có chắc chắn muốn thực thi lệnh:\n$:> " + atob(b64_encode))) {
            return;
        }
        loading('show');
        var xhr = vbotCreateXhr();
        xhr.open("POST", 'includes/php_ajax/Check_Connection.php');
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
        xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                if (xhr.status === 200) {
                    try {
                        loading('hide');
                        var result = JSON.parse(xhr.responseText);
                        if (result.success) {
                            var escHtml = function(s) {
                                return String(s == null ? '' : s)
                                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
                            };
                            var formattedData = escHtml(result.data).replace(/\n/g, "<br/>");
                            show_message("<font color=blue>" + escHtml(result.message) + "</font><br/><center><b>Dữ Liệu Trả Về</b></center><hr/><font color=green>" + formattedData + "</font>");
                        } else {
                            show_message("Yêu cầu không thành công: " + String(result.message || '').replace(/</g, '&lt;').replace(/>/g, '&gt;'));
                        }
                    } catch (e) {
                        loading('hide');
                        show_message("Lỗi khi phân tích phản hồi JSON: " + e);
                    }
                } else {
                    loading('hide');
                    show_message("Yêu cầu không thành công với mã trạng thái: " + xhr.status);
                }
            }
        };
        xhr.onerror = function() {
            loading('hide');
            show_message("Lỗi khi gửi yêu cầu tới server");
        };
        xhr.send("VBot_CMD=1&Command=" + encodeURIComponent(b64_encode));
    }

<?php } ?>
<?php if (in_array($webui_page_name, ['index.php', 'Config.php'], true)) { ?>
    //Tải lên file âm thanh theo giấ trị được chỉ định key_path
    function upload_File(key_path) {
        loading("show");
        var fileInput = document.getElementById(key_path);
        var files = fileInput.files;
        var formData = new FormData();
        if (files.length > 0) {
            for (var i = 0; i < files.length; i++) {
                formData.append('fileUpload[]', files[i]);
            }
            var xhr = vbotCreateXhr();
            formData.append(key_path, "1");
            xhr.open('POST', 'includes/php_ajax/Upload_file_path.php');
            xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
            xhr.onload = function() {
                loading("hide");
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (xhr.status === 200) {
                        if (document.getElementById("local-tab")) {
                            if (typeof media_player_search === 'function') {
                                media_player_search();
                            }
                        } else if (document.getElementById("select_cache_media")) {
                            media_player_search("Local");
                        } else if (document.getElementById("show_mp3_music_local")) {
                            list_audio_show_path('scan_Music_Local')
                        }
                        var uploadMessages = Array.isArray(response.messages)
                            ? response.messages.join('<br/>')
                            : (response.message || 'Phản hồi upload không hợp lệ');
                        show_message(uploadMessages);
                    } else {
                        show_message(response.message || response.error || ('Lỗi HTTP: ' + xhr.status));
                    }
                } catch (e) {
                    show_message('Lỗi phân tích JSON: ' + e.message);
                }
            };
            xhr.onerror = function() {
                show_message('Có lỗi xảy ra khi gửi yêu cầu');
            };
            xhr.send(formData);
        } else {
            loading("hide");
            show_message('Vui lòng chọn ít nhất một file');
        }
    }

<?php } ?>
<?php if (in_array($webui_page_name, $webui_media_pages, true)) { ?>
    //Điều khiển volume theo bước
    function control_volume(action) {
        loading("show");
        var data = JSON.stringify({
            "type": 2,
            "data": "volume",
            "action": action
        });
        var xhr = vbotCreateXhr();
        xhr.addEventListener("readystatechange", function() {
            if (this.readyState === 4) {
                loading("hide");
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);

                        if (response.success) {
                            showMessagePHP(response.message, 5);
                        } else {
                            show_message("Error: " + response.message);
                        }
                    } catch (e) {
                        show_message("Lỗi phân tích phản hồi JSON: " + e.message);
                    }
                } else {
                    show_message("Không thể kết nối đến API, Vui lòng kiểm tra lại API (Bật/Tắt) và VBot đã được chạy hay chưa, API: http status" + xhr.status);
                }
            }
        });
        xhr.open("POST", "<?php echo $URL_API_VBOT; ?>");
        xhr.setRequestHeader("Content-Type", "application/json");
        xhr.send(data);
    }

    //Điều khiển media player
    function control_media(action) {
        loading("show");
        var data = JSON.stringify({
            "type": 1,
            "data": "media_control",
            "action": action
        });
        var xhr = vbotCreateXhr();
        xhr.addEventListener("readystatechange", function() {
            if (this.readyState === 4) {
                loading("hide");
                if (xhr.status === 200) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            showMessagePHP(response.message, 5);
                        } else {
                            show_message("Lỗi: " + response.message);
                        }
                    } catch (e) {
                        show_message("Lỗi phân tích phản hồi JSON: " + e.message);
                    }
                } else {
                    show_message("Lỗi kết nối, Không thể kết nối đến máy chủ. Vui lòng kiểm tra kết nối mạng, API: http status" + xhr.status);
                }
            }
        });
        xhr.open("POST", "<?php echo $URL_API_VBOT; ?>");
        xhr.setRequestHeader("Content-Type", "application/json");
        xhr.send(data);
    }

    //Hàm lấy Audio Link
    function getAudioLink_newspaper(url_media) {
        return new Promise(function(resolve, reject) {
            var xhr = vbotCreateXhr();
            xhr.open("GET", "includes/php_ajax/Media_Player_Search.php?Get_Link_NewsPaper&url=" + encodeURIComponent(url_media));
            xhr.onload = function() {
                if (xhr.status === 200) {
                    try {
                        var responseData = JSON.parse(xhr.responseText);
                        if (responseData.success) {
                            resolve(responseData.data.audio_link);
                        } else {
                            reject(responseData.message);
                        }
                    } catch (e) {
                        reject("Không thể phân tích dữ liệu JSON.");
                    }
                } else {
                    reject("Có lỗi khi lấy dữ liệu. Mã trạng thái HTTP: " + xhr.status);
                }
            };
            xhr.onerror = function() {
                reject("Có lỗi xảy ra trong quá trình yêu cầu.");
            };
            xhr.send();
        });
    }

    //Hàm để phát nhạc (Media Player)
    function send_Media_Play_API(url_media, name_media = "", url_cover = "<?php echo $URL_Address; ?>/assets/img/icon_audio_local.png", media_source = "N/A") {
        loading("show");
        if (url_media.startsWith("https://baomoi.com/") || url_media.startsWith("https://tienphong.vn/") || url_media.startsWith("https://vietnamnet.vn/") || url_media.includes("24h.com.vn")) {
            getAudioLink_newspaper(url_media)
                .then(function(audioLink) {
                    url_media = audioLink;
                    startMediaPlayer(url_media, name_media, url_cover, media_source);
                })
                .catch(function(error) {
                    showMessagePHP("Có lỗi: " + error);
                    loading("hide");
                });

        } else {
            startMediaPlayer(url_media, name_media, url_cover, media_source);
        }
    }

    //Hàm khởi tạo phát nhạc
    function startMediaPlayer(url_media, name_media, url_cover, media_source) {
        var data = JSON.stringify({
            "type": 1,
            "data": "media_control",
            "action": "play",
            "media_link": url_media,
            "media_cover": url_cover,
            "media_name": name_media,
            "media_player_source": media_source
        });
        var xhr = vbotCreateXhr();
        xhr.addEventListener("readystatechange", function() {
            if (this.readyState === XMLHttpRequest.DONE) {
                loading("hide");
                if (this.status === 200) {
                    try {
                        var data = JSON.parse(this.responseText);
                        showMessagePHP(data.message, 7);
                    } catch (e) {
                        show_message("Lỗi phân tích JSON: " + e);
                    }
                } else {
                    show_message("Không thể kết nối đến API, Vui lòng kiểm tra lại API (Bật/Tắt) và VBot đã được chạy hay chưa, Lỗi HTTP: " + this.status, this.statusText);
                }
            }
        });
        xhr.open("POST", "<?php echo $URL_API_VBOT; ?>");
        xhr.setRequestHeader("Content-Type", "application/json");
        xhr.send(data);
    }

    //Get link Zingmp3
    function get_ZingMP3_Link(zing_id, zing_name, zing_cover, zing_artist) {
        loading("show");
        var xhr = vbotCreateXhr();
        var url = 'includes/php_ajax/Media_Player_Search.php?ZingMP3_GetLink&Zing_ID=' + zing_id;
        xhr.open('GET', url, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success == true) {
                        startMediaPlayer(data.url, zing_name + ' - ' + zing_artist, zing_cover, 'ZingMP3');
                    } else {
                        loading("hide");
                        show_message('Yêu cầu không thành công, Không lấy được link Player hoặc bạn có thể thử lại');
                    }
                } catch (e) {
                    loading("hide");
                    show_message('Lỗi phân tích cú pháp JSON:' + e);
                }
            } else if (xhr.readyState === 4) {
                loading("hide");
                show_message('Lỗi tìm nạp dữ liệu:' + xhr.status);
            }
        };
        xhr.send();
    }

	//Phát nhạc Youtube từ ID bài hát
	function play_Youtube_Link(youtube_id, youtube_name = null, youtube_cover = null) {
		if (youtube_id === null || youtube_id === '' || youtube_id === 'N/A') {
			show_message('Lỗi, không lấy được ID hoặc Link Video Youtube không hợp lệ');
			return;
		}
		var youtube_link = youtube_id;
		if (youtube_link.indexOf('http://') !== 0 && youtube_link.indexOf('https://') !== 0) {
			youtube_link = 'https://www.youtube.com/watch?v=' + youtube_link;
		}
		loading('show');
		var data = JSON.stringify({
			'type': 1,
			'data': 'media_control',
			'action': 'play',
			'media_link': youtube_link
		});
		var xhr = vbotCreateXhr();
		xhr.open('POST', '<?php echo $URL_API_VBOT; ?>', true);
		xhr.setRequestHeader('Content-Type', 'application/json; charset=UTF-8');
		xhr.onreadystatechange = function() {
			if (xhr.readyState !== 4) {
				return;
			}
			loading('hide');
			if (xhr.status === 200) {
				try {
					var response = JSON.parse(xhr.responseText);
					if (response.success === true) {
						return;
					}
					show_message(response.message || 'Yêu cầu phát Youtube không thành công');
				} catch (e) {
					show_message('Lỗi phân tích cú pháp JSON: ' + e);
				}
			} else {
				show_message('Lỗi tìm nạp dữ liệu: ' + xhr.status + ', Vui lòng kiểm tra lại API (Bật/Tắt) và VBot đã được chạy hay chưa');
			}
		};
		xhr.send(data);
	}

    //Get link play Youtube
    function get_Youtube_Link(youtube_id, youtube_name = null, youtube_cover = null) {
        if (youtube_id === null || youtube_id === "N/A") {
            show_message("Lỗi, không lấy được ID hoặc ID của Video Youtube này không hợp lệ");
            return;
        }
        loading("show");
        var xhr = vbotCreateXhr();
        var url = 'includes/php_ajax/Media_Player_Search.php?GetLink_Youtube&Youtube_ID=' + youtube_id;
        xhr.open('GET', url, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success == true) {
                        if (youtube_name == null) {
                            youtube_name = data.data.title;
                        }
                        if (youtube_cover == null) {
                            youtube_cover = data.data.cover;
                        }
                        startMediaPlayer(data.data.dlink, youtube_name, youtube_cover, 'Youtube');
                    } else {
                        loading("hide");
                        show_message('Yêu cầu không thành công, Không lấy được link Player hoặc bạn có thể thử lại');
                    }
                } catch (e) {
                    loading("hide");
                    show_message('Lỗi phân tích cú pháp JSON: ' + e);
                }
            } else if (xhr.readyState === 4) {
                loading("hide");
                show_message('Lỗi tìm nạp dữ liệu:' + xhr.status);
            }
        };
        xhr.send();
    }

<?php } ?>
    //Thay đổi kiểu hiển thị Log đầu ra và xóa Log API
    function change_og_display_style(action, dataKey, actionValue = false) {
        if (actionValue) {
            var data = JSON.stringify({
                "type": 2,
                "data": "logs",
                "action": action,
                "value": dataKey
            });
            var xhr = vbotCreateXhr();
            xhr.addEventListener("readystatechange", function() {
                if (this.readyState === 4) {
                    try {
                        if (this.status === 0) {
                            show_message('Lỗi: Không thể kết nối đến máy chủ. Vui lòng kiểm tra kết nối mạng, API, và Bot đã hoạt động chưa');
                            return;
                        } else if (this.status !== 200) {
                            show_message('Lỗi: Mã trạng thái HTTP ' + this.status);
                            return;
                        }
                        var response = JSON.parse(this.responseText);
                        if (response.success) {
                            showMessagePHP(response.message, 5);
                        } else {
                            show_message('Lỗi: ' + response.message);
                        }
                        const deleteLogCheckbox = document.getElementById('delete_log_api');
                        if (deleteLogCheckbox) {
                            deleteLogCheckbox.checked = false;
                        }
                    } catch (error) {
                        show_message('Đã xảy ra lỗi trong quá trình xử lý: ' + error.message);
                    }
                }
            });
            xhr.open("POST", "<?php echo $URL_API_VBOT; ?>");
            xhr.setRequestHeader("Content-Type", "application/json");
            xhr.send(data);
        }
    }

<?php if (in_array($webui_page_name, $webui_media_pages, true)) { ?>
    //Hiển thị dữ liệu cache Zingmp3
    function cacheZingMP3() {
        var inputElement = document.getElementById("tim_kiem_bai_hat_all");
        if (inputElement) {
            inputElement.style.display = "";
        }
        var xhr = vbotCreateXhr();
        xhr.open('GET', 'includes/php_ajax/Media_Player_Search.php?Cache_ZingMP3', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                var zingDataDiv = document.getElementById('show_list_ZingMP3');
                if (!zingDataDiv) {
                    zingDataDiv = document.getElementById('tableContainer');
                }
                try {
                    zingDataDiv.innerHTML = '';
                    if (!document.getElementById("song_name_value")) {
                        zingDataDiv.innerHTML += '<div class="input-group mb-3">' +
                            '<input required class="form-control border-success" type="text" name="song_name" id="song_name_value" placeholder="Tìm kiếm bài hát" title="Nhập tên bài hát cần tìm kiếm" value="">' +
                            '<div class="invalid-feedback">Cần nhập tên bài hát cần tìm kiếm</div>' +
                            '<button id="actionButton_Media" title="Tìm kiếm" class="btn btn-success border-success" type="button" onclick="media_player_search(\'ZingMP3\')"><i class="bi bi-search"></i></button>' +
                            '<button type="button" class="btn btn-primary border-success" onclick="cacheZingMP3()" title="Tải lại dữ liệu Cache"><i class="bi bi-arrow-repeat"></i></button></div>';
                        setTimeout(function() {
                            if (document.getElementById('song_name_value')) {
                                document.getElementById('song_name_value').addEventListener('input', checkInput_MediaPlayer);
                            }
                        }, 0);
                    }
                    var data = JSON.parse(xhr.responseText);
                    if (Array.isArray(data.data) && data.data.length > 0) {
                        zingDataDiv.innerHTML += 'Dữ Liệu Cache ZingMP3: '+
						' <button type="button" id="play_Button" name="play_Button" title="Phát toàn bộ dữ liệu tìm kiếm được từ ZingMP3" class="btn btn-primary btn-sm" onclick="playlist_media_control(\'zingmp3\')"><i class="bi bi-music-note-list"></i> <i class="bi bi-play-fill"></i></button> ' +
						' <button class="btn btn-warning btn-sm" title="Tải Xuống Dữ Liệu ZingMP3" onclick="downloadFile(\'<?php echo $VBot_Offline.'html/includes/cache/ZingMP3.json' ; ?>\')"><i class="bi bi-download"></i> <i class="bi bi-filetype-json"></i></button> ' +
						'<button class="btn btn-danger btn-sm" title="Xóa dữ liệu cache ZingMP3" onclick="cache_delete(\'ZingMP3\')"><i class="bi bi-trash"></i></button> <br/>';
                        data.data.forEach(function(cache_ZING) {
                            var safeName = vbotEscapeHtml(cache_ZING.name || '');
                            var safeArtist = vbotEscapeHtml(cache_ZING.artist || '');
                            var safeDuration = vbotEscapeHtml(cache_ZING.duration || 'N/A');
                            var safeThumb = vbotEscapeHtml(vbotSafeHttpUrl(cache_ZING.thumb));
                            var fileInfo = '<div style="display: flex; align-items: center; margin-bottom: 10px;">';
                            fileInfo += '<div style="flex-shrink: 0; margin-right: 15px;">';
                            fileInfo += '<img src="' + safeThumb + '" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px;"></div>';
                            fileInfo += '<div><p style="margin: 0; font-weight: bold;">Tên Bài Hát: <font color=green>' + safeName + '</font></p>';
                            fileInfo += '<p style="margin: 0; font-weight: bold;">Nghệ sĩ: <font color=green>' + safeArtist + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Lượng: <font color=green>' + safeDuration + '</font></p>';
                            fileInfo += '<button class="btn btn-success btn-sm" title="Phát: ' + safeName + '" onclick="' + vbotInlineHandler('get_ZingMP3_Link', [cache_ZING.id, cache_ZING.name, cache_ZING.thumb, cache_ZING.artist]) + '"><i class="bi bi-play-circle"></i></button>';
                            fileInfo += ' <button class="btn btn-primary btn-sm" title="Thêm vào danh sách phát: ' + safeName + '" onclick="' + vbotInlineHandler('addToPlaylist', [cache_ZING.name, cache_ZING.thumb, cache_ZING.id, cache_ZING.duration || 'N/A', null, 'ZingMP3', cache_ZING.id, null, cache_ZING.artist]) + '"><i class="bi bi-music-note-list"></i></button>';
                            fileInfo += ' <button class="btn btn-warning btn-sm" title="Tải Xuống: ' + safeName + '" onclick="' + vbotInlineHandler('dowload_ZingMP3_ID', [cache_ZING.id, cache_ZING.name]) + '"><i class="bi bi-download"></i></button>';
                            fileInfo += ' <button class="btn btn-info btn-sm" title="Tải Vào Thư Mục Local: ' + safeName + '" onclick="' + vbotInlineHandler('download_zingMp3_to_local', [cache_ZING.id, cache_ZING.name]) + '"><i class="bi bi-save2"></i></button>';
                            fileInfo += '</div></div>';
                            zingDataDiv.innerHTML += fileInfo;
                            adjustContainerStyle_tableContainer();
                        });
                    } else {
                        zingDataDiv.innerHTML += '<center>Không có dữ liệu ZingMP3 từ bộ nhớ cache</center>';
                    }
                } catch (e) {
                    show_message('Lỗi phân tích cache ZingMP3 JSON: ' + e);
                }
            } else {
                show_message('Không thể tải dữ liệu cache ZingMP3. Trạng thái: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            show_message('Lỗi khi thực hiện yêu cầu cache ZingMP3');
        };
        xhr.send();
    }

    //Hiển thị dữ liệu cache NhacCuaTui
    function cacheNhacCuaTui() {
        var inputElement = document.getElementById("tim_kiem_bai_hat_all");
        if (inputElement) {
            inputElement.style.display = "";
        }
        var xhr = vbotCreateXhr();
        xhr.open('GET', 'includes/php_ajax/Media_Player_Search.php?Cache_NhacCuaTui', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                var nhaccuatuiDataDiv = document.getElementById('show_list_NhacCuaTui');
                if (!nhaccuatuiDataDiv) {
                    nhaccuatuiDataDiv = document.getElementById('tableContainer');
                }
                try {
                    nhaccuatuiDataDiv.innerHTML = '';
                    if (!document.getElementById("song_name_value")) {
                        nhaccuatuiDataDiv.innerHTML += '<div class="input-group mb-3">' +
                            '<input required class="form-control border-success" type="text" name="song_name" id="song_name_value" placeholder="Tìm kiếm bài hát" title="Nhập tên bài hát cần tìm kiếm" value="">' +
                            '<div class="invalid-feedback">Cần nhập tên bài hát cần tìm kiếm</div>' +
                            '<button id="actionButton_Media" title="Tìm kiếm" class="btn btn-success border-success" type="button" onclick="media_player_search(\'NhacCuaTui\')"><i class="bi bi-search"></i></button>' +
                            '<button type="button" class="btn btn-primary border-success" onclick="cacheNhacCuaTui()" title="Tải lại dữ liệu Cache"><i class="bi bi-arrow-repeat"></i></button></div>';
                        setTimeout(function() {
                            if (document.getElementById('song_name_value')) {
                                document.getElementById('song_name_value').addEventListener('input', checkInput_MediaPlayer);
                            }
                        }, 0);
                    }
                    var data = JSON.parse(xhr.responseText);
                    if (Array.isArray(data.data) && data.data.length > 0) {
                        nhaccuatuiDataDiv.innerHTML += 'Dữ Liệu Cache NCT: ' +
						' <button type="button" id="play_Button" name="play_Button" title="Phát toàn bộ dữ liệu tìm kiếm được từ NhacCuaTui" class="btn btn-primary btn-sm" onclick="playlist_media_control(\'nhaccuatui\')"><i class="bi bi-music-note-list"></i> <i class="bi bi-play-fill"></i></button> ' +
						' <button class="btn btn-warning btn-sm" title="Tải Xuống Dữ Liệu NhacCuaTui" onclick="downloadFile(\'<?php echo $VBot_Offline.'html/includes/cache/NhacCuaTui.json' ; ?>\')"><i class="bi bi-download"></i> <i class="bi bi-filetype-json"></i></button> ' +
						'<button class="btn btn-danger btn-sm" title="Xóa dữ liệu cache NhacCuaTui" onclick="cache_delete(\'NhacCuaTui\')"><i class="bi bi-trash"></i></button> <br/>';
                        data.data.forEach(function(cache_nct) {
                            var safeName = vbotEscapeHtml(cache_nct.name || '');
                            var safeArtist = vbotEscapeHtml(cache_nct.artist || '');
                            var safeDuration = vbotEscapeHtml(cache_nct.duration || 'N/A');
                            var safeThumb = vbotEscapeHtml(vbotSafeHttpUrl(cache_nct.thumb));
                            var safeDownloadUrl = vbotSafeHttpUrl(String(cache_nct.url || '').substring(0, String(cache_nct.url || '').indexOf('.mp3') + 4));
                            var fileInfo = '<div style="display: flex; align-items: center; margin-bottom: 10px;">';
                            fileInfo += '<div style="flex-shrink: 0; margin-right: 15px;">';
                            fileInfo += '<img src="' + safeThumb + '" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px;"></div>';
                            fileInfo += '<div><p style="margin: 0; font-weight: bold;">Tên Bài Hát: <font color=green>' + safeName + '</font></p>';
                            fileInfo += '<p style="margin: 0; font-weight: bold;">Nghệ sĩ: <font color=green>' + safeArtist + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Lượng: <font color=green>' + safeDuration + '</font></p>';
                            fileInfo += '<button class="btn btn-success btn-sm" title="Phát: ' + safeName + '" onclick="' + vbotInlineHandler('startMediaPlayer', [cache_nct.url, cache_nct.name, cache_nct.thumb, 'NhacCuaTui']) + '"><i class="bi bi-play-circle"></i></button>';
                            fileInfo += ' <button class="btn btn-primary btn-sm" title="Thêm vào danh sách phát: ' + safeName + '" onclick="' + vbotInlineHandler('addToPlaylist', [cache_nct.name, cache_nct.thumb, cache_nct.url, cache_nct.duration || 'N/A', null, 'NhacCuaTui', cache_nct.url, null, cache_nct.artist]) + '"><i class="bi bi-music-note-list"></i></button>';
                            fileInfo += ' <button class="btn btn-warning btn-sm" title="Tải Xuống: ' + safeName + '" onclick="' + vbotInlineHandler('downloadFile', [safeDownloadUrl]) + '"><i class="bi bi-download"></i></button>';
                            fileInfo += ' <button class="btn btn-info btn-sm" title="Tải Vào Thư Mục Local: ' + safeName + '" onclick="' + vbotInlineHandler('download_Link_url_to_local', [cache_nct.url, cache_nct.name]) + '"><i class="bi bi-save2"></i></button>';
                            fileInfo += '</div></div>';
                            nhaccuatuiDataDiv.innerHTML += fileInfo;
                            adjustContainerStyle_tableContainer();
                        });
                    } else {
                        nhaccuatuiDataDiv.innerHTML += '<center>Không có dữ liệu NhacCuaTui từ bộ nhớ cache</center>';
                    }
                } catch (e) {
                    show_message('Lỗi phân tích cache NhacCuaTui JSON: ' + e);
                }
            } else {
                show_message('Không thể tải dữ liệu cache NhacCuaTui. Trạng thái: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            show_message('Lỗi khi thực hiện yêu cầu cache NhacCuaTui');
        };
        xhr.send();
    }

    //Hiển thị dữ liệu cache PodCast nếu có
    function cachePodCast() {
        var inputElement = document.getElementById("tim_kiem_bai_hat_all");
        if (inputElement) {
            inputElement.style.display = "";
        }
        var xhr = vbotCreateXhr();
        xhr.open('GET', 'includes/php_ajax/Media_Player_Search.php?Cache_PodCast', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                var fileListDiv = document.getElementById('show_list_PodCast');
                if (!fileListDiv) {
                    fileListDiv = document.getElementById('tableContainer');
                }
                try {
                    fileListDiv.innerHTML = '';
                    if (!document.getElementById("song_name_value")) {
                        fileListDiv.innerHTML += '<div class="input-group mb-3">' +
                            '<input required class="form-control border-success" type="text" name="song_name" id="song_name_value" placeholder="Tìm kiếm bài hát" title="Nhập tên bài hát cần tìm kiếm" value="">' +
                            '<div class="invalid-feedback">Cần nhập tên bài hát cần tìm kiếm</div>' +
                            '<button id="actionButton_Media" title="Tìm kiếm" class="btn btn-success border-success" type="button" onclick="media_player_search(\'PodCast\')"><i class="bi bi-search"></i></button>' +
                            '<button type="button" class="btn btn-primary border-success" onclick="cachePodCast()" title="Tải lại dữ liệu Cache"><i class="bi bi-arrow-repeat"></i></button></div>';
                        setTimeout(function() {
                            if (document.getElementById('song_name_value')) {
                                document.getElementById('song_name_value').addEventListener('input', checkInput_MediaPlayer);
                            }
                        }, 0);
                    }
                    var data = JSON.parse(xhr.responseText);
                    if (Array.isArray(data.data) && data.data.length > 0) {
                        fileListDiv.innerHTML += 'Dữ Liệu Cache PodCast: ' +
						' <button class="btn btn-warning btn-sm" title="Tải Xuống Dữ Liệu PodCast" onclick="downloadFile(\'<?php echo $VBot_Offline.'html/includes/cache/PodCast.json' ; ?>\')"><i class="bi bi-download"></i> <i class="bi bi-filetype-json"></i></button> ' +
						' <button class="btn btn-danger btn-sm" title="Xóa dữ liệu cache PodCast" onclick="cache_delete(\'PodCast\')"><i class="bi bi-trash"></i></button><br/>';
                        data.data.forEach(function(podcast) {
                            var safeTitle = vbotEscapeHtml(podcast.title || '');
                            var safeCover = vbotEscapeHtml(vbotSafeHttpUrl(podcast.cover));
                            var safeAudio = vbotSafeHttpUrl(podcast.audio);
                            var fileInfo = '<div style="display: flex; align-items: center; margin-bottom: 10px;">';
                            fileInfo += '<div style="flex-shrink: 0; margin-right: 15px;">';
                            fileInfo += '<img src="' + safeCover + '" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px;"></div>';
                            fileInfo += '<div><p style="margin: 0; font-weight: bold;">Tên Bài Hát: <font color=green>' + safeTitle + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Lượng: <font color=green>' + vbotEscapeHtml(podcast.duration || 'N/A') + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thể Loại: <font color=green>' + vbotEscapeHtml(podcast.description || 'N/A') + '</font></p>';
                            fileInfo += '<button class="btn btn-success btn-sm" title="Phát: ' + safeTitle + '" onclick="' + vbotInlineHandler('startMediaPlayer', [safeAudio, podcast.title, podcast.cover]) + '"><i class="bi bi-play-circle"></i></button>';
                            fileInfo += ' <button class="btn btn-primary btn-sm" title="Thêm vào danh sách phát: ' + safeTitle + '" onclick="' + vbotInlineHandler('addToPlaylist', [podcast.title, podcast.cover, safeAudio, podcast.duration || 'N/A', podcast.description || 'N/A', 'PodCast', safeAudio, null, null]) + '"><i class="bi bi-music-note-list"></i></button>';
                            fileInfo += ' <button class="btn btn-warning btn-sm" title="Tải Xuống: ' + safeTitle + '" onclick="' + vbotInlineHandler('download_AUDIO_URL', [safeAudio, podcast.title]) + '"><i class="bi bi-download"></i></button>';
                            fileInfo += ' <button class="btn btn-danger btn-sm" title="Tải Vào Thư Mục Local: ' + safeTitle + '" onclick="' + vbotInlineHandler('download_Link_url_to_local', [safeAudio, podcast.title]) + '"><i class="bi bi-save2"></i></button>';
                            fileInfo += ' <a href="' + vbotEscapeHtml(safeAudio) + '" target="_blank" rel="noopener noreferrer"><button class="btn btn-info" title="Mở trong tab mới: ' + safeTitle + '"><i class="bi bi-box-arrow-up-right"></i></button></a>';
                            fileInfo += '</div></div>';
                            fileListDiv.innerHTML += fileInfo;
                            adjustContainerStyle_tableContainer();
                        });
                    } else {
                        fileListDiv.innerHTML += '<center>Không có dữ liệu PodCast từ bộ nhớ cache</center>';
                    }
                } catch (e) {
                    show_message('Lỗi phân tích cache PodCast JSON: ' + e);
                }
            } else {
                show_message('Không thể tải dữ liệu cache PodCast. Trạng thái: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            show_message('Lỗi khi thực hiện yêu cầu cache PodCast');
        };
        xhr.send();
    }

    //Lấy và hiển thị dữ liệu cache báo, tin tức
    function cache_NewsPaper() {
        var inputElement = document.getElementById("tim_kiem_bai_hat_all");
        if (inputElement) {
            inputElement.style.display = "none";
        }
        loading('show');
        var xhr = vbotCreateXhr();
        var url = "includes/php_ajax/Media_Player_Search.php?Cache_NewsPaper";
        xhr.open("GET", url, true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                loading('hide');
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (Array.isArray(response.data) && response.data.length > 0) {
                        var fileListDiv = document.getElementById('show_list_news_paper');
                        if (!fileListDiv) {
                            fileListDiv = document.getElementById('tableContainer');
                            document.getElementById('tableContainer').style.display = '';
                            document.getElementById('tableContainer').style.height = '600px';
                            document.getElementById('tableContainer').style.overflowY = 'auto';
                        }
                        fileListDiv.innerHTML = '';
                        fileListDiv.innerHTML += '<b>Dữ Liệu Cache: '+ vbotEscapeHtml(response.data[0].source || 'N/A') +' </b> ' +
						' <button class="btn btn-success btn-sm" title="Phát toàn bộ" onclick="play_playlist_json_path(\'<?php echo $directory_path; ?>/includes/cache/<?php echo $Config['media_player']['news_paper']['newspaper_file_name']; ?>\')"><i class="bi bi-music-note-list"></i> <i class="bi bi-play-fill"></i></button> '+
						' <button class="btn btn-warning btn-sm" title="Tải Xuống Dữ Liệu Báo, Tin Tức" onclick="downloadFile(\'<?php echo $VBot_Offline.'html/includes/cache/News_Paper.json' ; ?>\')"><i class="bi bi-download"></i> <i class="bi bi-filetype-json"></i></button> ';
                        response.data.forEach(function(news_paper) {
                            var safeTitle = vbotEscapeHtml(news_paper.title || '');
                            var safeCover = vbotEscapeHtml(vbotSafeHttpUrl(news_paper.cover));
                            var safeAudio = vbotSafeHttpUrl(news_paper.audio);
                            var fileInfo = '<div style="display: flex; align-items: center; margin-bottom: 10px;">';
                            fileInfo += '<div style="flex-shrink: 0; margin-right: 15px;">';
                            fileInfo += '<img src="' + safeCover + '" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px;"></div>';
                            fileInfo += '<div><p style="margin: 0; font-weight: bold;">Tiêu Đề: <font color=green>' + safeTitle + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Gian Tạo: <font color=green>' + vbotEscapeHtml(news_paper.publish_time || 'N/A') + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Lượng: <font color=green>' + vbotEscapeHtml(news_paper.duration || 'N/A') + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Nguồn: <font color=green>' + vbotEscapeHtml(news_paper.source || 'N/A') + '</font></p>';
                            fileInfo += '<button class="btn btn-success btn-sm" title="Phát: ' + safeTitle + '" onclick="' + vbotInlineHandler('send_Media_Play_API', [safeAudio, news_paper.title, news_paper.cover]) + '"><i class="bi bi-play-circle"></i></button>';
                            fileInfo += ' <a href="' + vbotEscapeHtml(safeAudio) + '" target="_blank" rel="noopener noreferrer"><button class="btn btn-info btn-sm" title="Mở trong tab mới: ' + safeTitle + '"><i class="bi bi-box-arrow-up-right"></i></button></a>';
                            fileInfo += '</div></div>';
                            fileListDiv.innerHTML += fileInfo;
                        });
                    } else {
                        show_message('<center>Không có dữ liệu Báo, Tin Tức từ bộ nhớ cache</center>');
                    }
                } catch (e) {
                    show_message('Lỗi phân tích JSON: ' + e);
                }
            } else {
                loading('hide');
                show_message('Lỗi yêu cầu API: ' + xhr.status + ", " + xhr.statusText);
            }
        };
        xhr.onerror = function() {
            loading('hide');
            show_message('Lỗi kết nối tới server');
        };
        xhr.send();
    }

    //hiển thị dữ liệu cache Link/URL thẻ input nhập link
    function cache_Link_URL() {
        var inputElement = document.getElementById("tim_kiem_bai_hat_all");
        if (inputElement) {
            inputElement.style.display = "";
        }
		var fileListDiv = document.getElementById('show_list_Link_URL');
		if (!fileListDiv) {
			fileListDiv = document.getElementById('tableContainer');
			document.getElementById('tableContainer').style.cssText = "height: auto; max-height: 600px; overflow-y: auto;";
		}
		try {
			fileListDiv.innerHTML = '';
			if (!document.getElementById("song_name_value")) {
				fileListDiv.innerHTML += '<div class="input-group mb-3">' +
					'<input required class="form-control border-success" type="text" name="song_name" id="song_name_value" placeholder="Cần nhập url/link nguồn âm thanh http, https" title="Nhập tên bài hát cần tìm kiếm hoặc nhập url/link Youtube" value="">' +
					'<div class="invalid-feedback">Cần nhập tên bài hát cần tìm kiếm</div>' +
					'<button id="actionButton_URL_Link" title="Phát Từ URL/Link" class="btn btn-success border-success" type="button" onclick="media_player_url(\'url_link\')"><i class="bi bi-play-circle" title="Phát bằng địa chỉ URL/Link"></i></button>';
			}
		}catch (e) {
			show_message('Lỗi: ' + e);
		}
    }

    //hiển thị dữ liệu cache Youtube
    function cacheYoutube() {
        var inputElement = document.getElementById("tim_kiem_bai_hat_all");
        if (inputElement) {
            inputElement.style.display = "";
        }
        var xhr = vbotCreateXhr();
        xhr.open('GET', 'includes/php_ajax/Media_Player_Search.php?Cache_Youtube', true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                var fileListDiv = document.getElementById('show_list_Youtube');
                if (!fileListDiv) {
                    fileListDiv = document.getElementById('tableContainer');
                }
                try {
                    fileListDiv.innerHTML = '';
                    if (!document.getElementById("song_name_value")) {
                        fileListDiv.innerHTML += '<div class="input-group mb-3">' +
                            '<input required class="form-control border-success" type="text" name="song_name" id="song_name_value" placeholder="Tìm kiếm bài hát hoặc nhập url/link Youtube" title="Nhập tên bài hát cần tìm kiếm hoặc nhập url/link Youtube" value="">' +
                            '<div class="invalid-feedback">Cần nhập tên bài hát cần tìm kiếm</div>' +
                            '<button id="actionButton_Media" title="Tìm kiếm" class="btn btn-success border-success" type="button" onclick="media_player_search(\'Youtube\')"><i class="bi bi-search"></i></button>' +
                            '<button type="button" class="btn btn-primary border-success" onclick="cacheYoutube()" title="Tải lại dữ liệu Cache"><i class="bi bi-arrow-repeat"></i></button></div>';
                        setTimeout(function() {
                            if (document.getElementById('song_name_value')) {
                                document.getElementById('song_name_value').addEventListener('input', checkInput_MediaPlayer);
                            }
                        }, 0);
                    }
                    var data = JSON.parse(xhr.responseText);
                    if (Array.isArray(data.data) && data.data.length > 0) {
                        fileListDiv.innerHTML += 'Dữ Liệu Cache Youtube: ' +
						' <button type="button" id="play_Button" name="play_Button" title="Phát toàn bộ dữ liệu tìm kiếm được từ Youtube" class="btn btn-primary btn-sm" onclick="playlist_media_control(\'youtube\')"><i class="bi bi-music-note-list"></i> <i class="bi bi-play-fill"></i></button> ' +
						' <button class="btn btn-warning btn-sm" title="Tải Xuống Dữ Liệu Youtube" onclick="downloadFile(\'<?php echo $VBot_Offline.'html/includes/cache/Youtube.json' ; ?>\')"><i class="bi bi-download"></i> <i class="bi bi-filetype-json"></i></button> ' +
						' <button class="btn btn-danger btn-sm" title="Xóa dữ liệu cache Youtube" onclick="cache_delete(\'Youtube\')"><i class="bi bi-trash"></i></button> <br/>';
                        data.data.forEach(function(youtube) {
                            var rawDescription = String(youtube.description || '');
                            var description = rawDescription.length > 70 ? rawDescription.substring(0, 70) + '...' : rawDescription;
                            var safeTitle = vbotEscapeHtml(youtube.title || '');
                            var safeCover = vbotEscapeHtml(vbotSafeHttpUrl(youtube.cover));
                            var safeId = String(youtube.id || '').replace(/[^A-Za-z0-9_-]/g, '');
                            var youtubeUrl = 'https://www.youtube.com/watch?v=' + safeId;
                            var fileInfo = '<div style="display: flex; align-items: center; margin-bottom: 10px;">';
                            fileInfo += '<div style="flex-shrink: 0; margin-right: 15px;">';
                            fileInfo += '<img src="' + safeCover + '" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px;"></div>';
                            fileInfo += '<div><p style="margin: 0; font-weight: bold;">Tên Bài Hát: <font color=green>' + safeTitle + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Kênh: <font color=green>' + vbotEscapeHtml(youtube.channelTitle || 'N/A') + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Lượng: <font color=green>' + vbotEscapeHtml(youtube.duration || 'N/A') + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Mô tả: <font color="green">' + vbotEscapeHtml(description || 'N/A') + '</font></p>';
                            //fileInfo += '<button class="btn btn-success btn-sm" title="Phát: ' + youtube.title + '" onclick="get_Youtube_Link(\'' + youtube.id + '\', \'' + youtube.title + '\', \'' + youtube.cover + '\')"><i class="bi bi-play-circle"></i></button>';
                            fileInfo += '<button class="btn btn-success btn-sm" title="Phát: ' + safeTitle + '" onclick="' + vbotInlineHandler('play_Youtube_Link', [safeId, youtube.title, youtube.cover]) + '"><i class="bi bi-play-circle"></i></button>';
                            fileInfo += ' <button class="btn btn-primary btn-sm" title="Thêm vào danh sách phát: ' + safeTitle + '" onclick="' + vbotInlineHandler('addToPlaylist', [youtube.title, youtube.cover, youtubeUrl, youtube.duration || 'N/A', description || 'N/A', 'Youtube', safeId, youtube.channelTitle || 'N/A', null]) + '"><i class="bi bi-music-note-list"></i></button>';
                            fileInfo += ' <a href="' + youtubeUrl + '" target="_blank" rel="noopener noreferrer"><button class="btn btn-info btn-sm" title="Mở trong tab mới: ' + safeTitle + '"><i class="bi bi-box-arrow-up-right"></i></button></a>';
                            fileInfo += '</div></div>';
                            fileListDiv.innerHTML += fileInfo;
                            adjustContainerStyle_tableContainer();
                        });
                    } else {
                        fileListDiv.innerHTML += '<center>Không có dữ liệu Youtube từ bộ nhớ cache</center>';
                    }
                } catch (e) {
                    show_message('Lỗi phân tích cache Youtube JSON: ' + e);
                }
            } else {
                show_message('Không thể tải dữ liệu cache Youtube. Trạng thái: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            show_message('Lỗi khi thực hiện yêu cầu cache Youtube');
        };
        xhr.send();
    }

    let playlistAddPendingSong = null;
    let playlistAddCreatingNew = false;

    function playlistAddMessage(text, error=false) {
        const element = document.getElementById('playlist-add-target-message');
        if (!element) return;
        element.textContent = text;
        element.className = 'alert mt-3 mb-0 ' + (error ? 'alert-danger' : 'alert-success');
    }

    function playlistToggleCreateNew(createNew) {
        playlistAddCreatingNew = createNew === true;
        const fields = document.getElementById('playlist-add-new-fields');
        const toggle = document.getElementById('playlist-add-new-toggle');
        const select = document.getElementById('playlist-add-target-select');
        if (fields) fields.classList.toggle('d-none', !playlistAddCreatingNew);
        if (toggle) toggle.classList.toggle('d-none', playlistAddCreatingNew);
        if (select) select.disabled = playlistAddCreatingNew;
        if (playlistAddCreatingNew) {
            const input = document.getElementById('playlist-add-new-name');
            if (input) { input.value = ''; setTimeout(() => input.focus(), 50); }
        }
    }

    async function addToPlaylist(title, cover, audio, duration, description, source, id, channelTitle, artist) {
        playlistAddPendingSong = {title, cover, audio, duration, description, source, id, channelTitle, artist};
        loading("show");
        try {
            const response = await vbotFetchWithTimeout('includes/php_ajax/Media_Player_Search.php?Playlist_Manager=1', {cache:'no-store'});
            const manager = await response.json();
            if (!response.ok || manager.success === false) throw new Error(manager.message || 'Không tải được danh sách PlayList');
            const select = document.getElementById('playlist-add-target-select');
            select.replaceChildren();
            (manager.playlists || []).forEach(item => {
                const option = new Option(item.name + ' (' + Number(item.item_count || 0) + ' bài)', item.id);
                option.selected = item.id === manager.active_id;
                select.add(option);
            });
            document.getElementById('playlist-add-song-title').textContent = 'Bài hát: ' + title;
            document.getElementById('playlist-add-target-message').className = 'alert d-none mt-3 mb-0';
            playlistToggleCreateNew(false);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('playlistAddTargetModal')).show();
        } catch (error) {
            show_message('Lỗi: ' + error.message);
        } finally {
            loading("hide");
        }
    }

    async function confirmAddToPlaylist() {
        if (!playlistAddPendingSong) return;
        const confirmButton = document.getElementById('playlist-add-confirm');
        confirmButton.disabled = true;
        loading("show");
        try {
            let targetId = document.getElementById('playlist-add-target-select').value;
            let targetName = document.getElementById('playlist-add-target-select').selectedOptions[0]?.textContent || 'PlayList';
            if (playlistAddCreatingNew) {
                const newName = document.getElementById('playlist-add-new-name').value.trim();
                if (!newName) throw new Error('Hãy nhập tên playlist mới');
                const createBody = new URLSearchParams({playlist_manager_action:'create', playlist_name:newName});
                const createResponse = await vbotFetchWithTimeout('includes/php_ajax/Media_Player_Search.php', {
                    method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':window.VBOT_CSRF_TOKEN||''}, body:createBody
                });
                const created = await createResponse.json();
                if (!createResponse.ok || !created.success) throw new Error(created.message || 'Không thể tạo playlist mới');
                targetId = created.playlist_id;
                targetName = newName;
                if (typeof selectedPlaylistId !== 'undefined') selectedPlaylistId = targetId;
            }

            if (!targetId) throw new Error('Hãy chọn playlist nhận bài hát');
            const songBody = new URLSearchParams({playlist_ADD:'1', playlist_id:targetId});
            Object.entries(playlistAddPendingSong).forEach(([key, value]) => songBody.set(key, value == null ? 'null' : String(value)));
            const addResponse = await vbotFetchWithTimeout('includes/php_ajax/Media_Player_Search.php', {
                method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded','X-CSRF-Token':window.VBOT_CSRF_TOKEN||''}, body:songBody
            });
            const added = await addResponse.json();
            if (!addResponse.ok || !added.success) throw new Error(added.message || 'Không thể thêm bài hát');

            bootstrap.Modal.getInstance(document.getElementById('playlistAddTargetModal'))?.hide();
            showMessagePHP('Đã thêm ' + playlistAddPendingSong.title + ' vào ' + targetName, 5);
            playlistAddPendingSong = null;
            if (typeof loadPlayList === 'function' && document.getElementById('playlist-manager-select')) loadPlayList();
        } catch (error) {
            playlistAddMessage(error.message, true);
        } finally {
            confirmButton.disabled = false;
            loading("hide");
        }
    }

    //Xóa toàn bộ playlist hoặc 1 số bài
    function deleteFromPlaylist(action, idsList, confirmed = false) {
        if (action === "delete_all" && !confirmed) {
            if (typeof playlistOpenDialog === 'function') playlistOpenDialog('delete_all');
            return;
        }
        loading("show");
        const xhr = vbotCreateXhr();
        xhr.open("POST", "includes/php_ajax/Media_Player_Search.php", true);
        xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
        xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
        const data = 'playlist_DELETE=1&action=' + encodeURIComponent(action) + '&ids_list=' + encodeURIComponent(idsList || "") +
            '&playlist_id=' + encodeURIComponent(typeof selectedPlaylistId !== 'undefined' ? (selectedPlaylistId || '') : '');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4) {
                loading("hide");
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (!response.success) throw new Error(response.message || 'Không thể cập nhật PlayList');
                    showMessagePHP(response.message, 4);
                    if (typeof loadPlayList === "function") {
                        loadPlayList();
                    } else {
                        cachePlayList();
                    }
                } catch(error) {
                    show_message(error.message || 'Phản hồi PlayList không hợp lệ');
                }
            }
        };
        xhr.onerror = function() {
            loading("hide");
            show_message('Không thể kết nối API PlayList');
        };
        xhr.send(data);
    }

    //Tìm kiếm Media theo Nguồn phát được chọn
    function media_player_search(select_name = null) {
        loading("show");
        var searchInputElement = document.getElementById('song_name_value');
        let searchInput = null;
        if (searchInputElement) {
            searchInput = searchInputElement.value.trim();
        } else {
            searchInput = null;
        }
        if (!select_name) {
            const buttons = document.querySelectorAll('#select_source_media_music .nav-link');
            buttons.forEach(button => {
                if (button.classList.contains('active')) {
                    select_name = button.getAttribute('name');
                }
            });
        }
        if (!select_name) {
            loading("hide");
            show_message('Chọn nguồn nhạc không hợp lệ, vui lòng chọn nguồn khác.');
            return;
        }
        if (select_name === "PlayList") {
            loading("hide");
            show_message('Chưa cập nhật chức năng tìm kiếm bài hát ở PlayList');
            return;
        }
        if (searchInput === '' && (select_name !== 'Local' && select_name !== 'Radio')) {
            loading("hide");
            show_message('Cần nhập tên bài hát để tìm kiếm.');
            return;
        }
        var xhr = vbotCreateXhr();
        var url;
        switch (select_name) {
            case 'Local':
                url = 'includes/php_ajax/Media_Player_Search.php?Local';
                break;
            case 'ZingMP3':
                url = 'includes/php_ajax/Media_Player_Search.php?ZingMP3_Search&SongName=' + searchInput;
                break;
            case 'NhacCuaTui':
                url = 'includes/php_ajax/Media_Player_Search.php?NhacCuaTui_Search&SongName=' + searchInput;
                break;
            case 'PodCast':
                url = 'includes/php_ajax/Media_Player_Search.php?podcast_Search&PodCastName=' + searchInput + '&Limit=1';
                break;
            case 'Youtube':
                url = 'includes/php_ajax/Media_Player_Search.php?Youtube_Search&Name=' + searchInput + '&Limit=20';
                break;
            case 'Radio':
                url = 'includes/php_ajax/Media_Player_Search.php?Radio';
                break;
            default:
                loading("hide");
                show_message('Chọn nguồn nhạc không hợp lệ, nguồn nhạc ' + select_name + ' không cho phép tìm kiếm');
                return;
        }
        xhr.open('GET', url, true);
        xhr.onload = function() {
            loading("hide");
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
					//console.log(data);
                    switch (select_name) {
                        case 'Local':
                            processLocalData(data);
                            break;
                        case 'ZingMP3':
                            processZingMP3Data(data);
                            break;
                        case 'NhacCuaTui':
                            processNhacCuaTuiData(data);
                            break;
                        case 'PodCast':
                            processPodCastData(data);
                            break;
                        case 'Youtube':
                            processYoutubeData(data);
                            break;
                        case 'Radio':
                            processRadioData(data);
                            break;
                    }
                } catch (e) {
                    loading("hide");
                    show_message('Lỗi phân tích JSON: ' + e);
                }
            } else {
                loading("hide");
                show_message('Lỗi yêu cầu: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            loading("hide");
            show_message('Lỗi mạng');
        };
        xhr.send();
    }

    // Hàm xử lý dữ liệu Radio
    function processRadioData(data_media_Radio) {
        var fileListDiv = document.getElementById('show_list_Radio');
        if (!fileListDiv) {
            fileListDiv = document.getElementById('tableContainer');
        }
        fileListDiv.innerHTML = '';
        if (Array.isArray(data_media_Radio)) {
            data_media_Radio.forEach(function(radio) {
                var name = radio.name;
                var cover = "<?php echo $URL_Address; ?>/assets/img/radio_icon.png";
                var size = radio.size;
                var fileInfo = '<div style="display: flex; align-items: center; margin-bottom: 10px;">';
                fileInfo += '<div style="flex-shrink: 0; margin-right: 15px;">';
                fileInfo += '<img src="' + cover + '" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px;"></div>';
                var safeRadioName = vbotEscapeHtml(radio.name || '');
                fileInfo += '<div><p style="margin: 0; font-weight: bold;">Tên đài: <font color=green>' + safeRadioName + '</font></p>';
                fileInfo += '<button class="btn btn-success" title="Phát đài radio: ' + safeRadioName + '" onclick="' + vbotInlineHandler('startMediaPlayer', [radio.full_path, radio.name, cover, 'Radio']) + '"><i class="bi bi-play-circle"></i></button>';
                fileInfo += '</div></div>';
                fileListDiv.innerHTML += fileInfo;
                adjustContainerStyle_tableContainer();
            });
        } else {
            show_message('Dữ liệu trả về không hợp lệ.');
        }
    }

    //Lấy và hiển thị dữ liệu báo, tin tức
    function fetchData_NewsPaper(newspaper_link) {
        loading('show');
        var xhr = vbotCreateXhr();
        var url = "includes/php_ajax/Media_Player_Search.php?newspaper&link=" + newspaper_link;
        xhr.open("GET", url, true);
        xhr.onload = function() {
            if (xhr.status === 200) {
                loading('hide');
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        showMessagePHP(response.message, 3);
                        var fileListDiv = document.getElementById('show_list_news_paper');
                        if (!fileListDiv) {
                            fileListDiv = document.getElementById('tableContainer');
                            document.getElementById('tableContainer').style.display = '';
                            document.getElementById('tableContainer').style.height = '600px';
                            document.getElementById('tableContainer').style.overflowY = 'auto';
                        }
                        fileListDiv.innerHTML = '';
                        fileListDiv.innerHTML += '<b>Dữ Liệu Tìm Kiếm Báo: ' + vbotEscapeHtml(response.data[0].source || 'N/A') + ' </b> <button class="btn btn-success" title="Phát toàn bộ" onclick="play_playlist_json_path(\'<?php echo $directory_path; ?>/includes/cache/<?php echo $Config['media_player']['news_paper']['newspaper_file_name']; ?>\')"><i class="bi bi-music-note-list"></i> <i class="bi bi-play-fill"></i></button>';
                        response.data.forEach(function(news_paper) {
                            var safeTitle = vbotEscapeHtml(news_paper.title || '');
                            var safeCover = vbotEscapeHtml(vbotSafeHttpUrl(news_paper.cover));
                            var safeAudio = vbotSafeHttpUrl(news_paper.audio);
                            var fileInfo = '<div style="display: flex; align-items: center; margin-bottom: 10px;">';
                            fileInfo += '<div style="flex-shrink: 0; margin-right: 15px;">';
                            fileInfo += '<img src="' + safeCover + '" style="width: 150px; height: 150px; object-fit: cover; border-radius: 10px;"></div>';
                            fileInfo += '<div><p style="margin: 0; font-weight: bold;">Tiêu Đề: <font color=green>' + safeTitle + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Gian Tạo: <font color=green>' + vbotEscapeHtml(news_paper.publish_time || 'N/A') + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Thời Lượng: <font color=green>' + vbotEscapeHtml(news_paper.duration || 'N/A') + '</font></p>';
                            fileInfo += '<p style="margin: 0;">Nguồn: <font color=green>' + vbotEscapeHtml(news_paper.source || 'N/A') + '</font></p>';
                            fileInfo += '<button class="btn btn-success" title="Phát: ' + safeTitle + '" onclick="' + vbotInlineHandler('send_Media_Play_API', [safeAudio, news_paper.title, news_paper.cover]) + '"><i class="bi bi-play-circle"></i></button>';
                            //fileInfo += ' <button class="btn btn-primary" title="Thêm vào danh sách phát: ' + news_paper.title + '" onclick="addToPlaylist(\'' + news_paper.title + '\', \'' + news_paper.cover + '\', \'' + news_paper.audio + '\', \'' + (news_paper.duration || 'N/A') + '\', \'' + (news_paper.description || 'N/A') + '\', \''+news_paper.source+'\', \'' + news_paper.audio + '\', null, null)"><i class="bi bi-music-note-list"></i></button>';
                            fileInfo += ' <a href="' + vbotEscapeHtml(safeAudio) + '" target="_blank" rel="noopener noreferrer"><button class="btn btn-info" title="Mở trong tab mới: ' + safeTitle + '"><i class="bi bi-box-arrow-up-right"></i></button></a>';
                            fileInfo += '</div></div>';
                            fileListDiv.innerHTML += fileInfo;
                        });
                    } else {
                        show_message('Lỗi: ' + response.message);
                    }
                } catch (e) {
                    show_message('Lỗi phân tích JSON: ' + e);
                }
            } else {
                loading('hide');
                show_message('Lỗi yêu cầu API: ' + xhr.status + ", " + xhr.statusText);
            }
        };
        xhr.onerror = function() {
            loading('hide');
            show_message('Lỗi kết nối tới server');
        };
        xhr.send();
    }

    //Xóa dữ liệu cache bài hát theo nguồn nhạc
    function cache_delete(source_cache) {
        var xhr = vbotCreateXhr();
        xhr.open('POST', 'includes/php_ajax/Media_Player_Search.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
        xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
        xhr.onload = function() {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success) {
                        showMessagePHP(data.message, 5);
                        if (source_cache === "ZingMP3") {
                            cacheZingMP3();
                        } else if (source_cache === "Youtube") {
                            cacheYoutube();
                        } else if (source_cache === "PodCast") {
                            cachePodCast();
                        }
                    } else {
                        show_message(data.message);
                    }
                } catch (e) {
                    show_message('Lỗi phân tích JSON: ' + e.message);
                }
            } else {
                show_message('Không thể tải dữ liệu. Trạng thái: ' + xhr.status);
            }
        };
        xhr.onerror = function() {
            show_message('Lỗi khi thực hiện yêu cầu đến máy chủ.');
        };
        xhr.send('cache_delete=' + encodeURIComponent(source_cache));
    }

    //Xử lý Play, next, prev phaylist
	function playlist_media_control(action_control = null) {
		loading("show");
		let payload = {
			type: 1,
			data: "media_control",
			action: "play_list"
		};
		if (action_control === 'next' || action_control === 'prev') {
			payload.control = action_control;
		} else if (action_control === 'local') {
			payload.source_playlist = "local";
		}else if (action_control === 'youtube') {
			payload.source_playlist = "youtube";
		}else if (action_control === 'zingmp3') {
			payload.source_playlist = "zingmp3";
		}else if (action_control === 'nhaccuatui') {
			payload.source_playlist = "nhaccuatui";
		} else if (action_control === 'managed') {
			payload.source_playlist = "managed";
			payload.playlist_id = (typeof selectedPlaylistId !== 'undefined' ? selectedPlaylistId : null);
		} else {
			payload.source_playlist = true;
		}
		const xhr = vbotCreateXhr();
		xhr.onreadystatechange = function () {
			if (xhr.readyState === 4) {
				loading("hide");
				try {
					const text = xhr.responseText.trim();
					if (text.startsWith("{") || text.startsWith("[")) {
						const response = JSON.parse(text);
						showMessagePHP(response.message, response.success ? 3 : 5);
					} else {
						show_message("Không thể kết nối API: dữ liệu không phải JSON");
					}
				} catch (error) {
					show_message("Lỗi xử lý phản hồi: " + error);
				}
			}
		};
		xhr.onerror = function () {
			loading("hide");
			show_message("Yêu cầu thất bại: VBot chưa chạy hoặc API chưa bật");
		};
		xhr.open("POST", "<?php echo $URL_API_VBOT; ?>");
		xhr.setRequestHeader("Content-Type", "application/json");
		xhr.send(JSON.stringify(payload));
	}

<?php } ?>
    //xử lý Nghe thử các file âm thanh
    let audioPreviewRequest = null;
    let audioPreviewGeneration = 0;
    function stopAudio() {
        audioPreviewGeneration++;
        if (audioPreviewRequest) {
            audioPreviewRequest.abort();
            audioPreviewRequest = null;
        }
        const player = document.getElementById('audioPlayer');
        if (player) {
            player.pause();
            player.removeAttribute('src');
            player.load();
        }
        loading("hide");
    }
    function playAudio(filePath) {
        stopAudio();
        const generation = audioPreviewGeneration;
        loading("show");
        function getMimeType(extension) {
            const mimeTypes = {
                'mp3': 'audio/mpeg',
                'wav': 'audio/wav',
                'ogg': 'audio/ogg',
                'aac': 'audio/aac',
                'm4a': 'audio/mp4',
                'flac': 'audio/flac',
            };
            return mimeTypes[extension.toLowerCase()] || 'application/octet-stream';
        }
        const audioPlayer = document.getElementById('audioPlayer');
        if (filePath.startsWith('http')) {
            loading("hide");
            if (filePath.toLowerCase().includes("m3u8")) {
                playHLS(filePath);
            } else {
                audioPlayer.src = filePath;
                audioPlayer.load();
                audioPlayer.play().catch(function(error) {
                    show_message('Lỗi khi phát âm thanh: ' + error.message);
                });
            }
            return;
        }
        const xhr = vbotCreateXhr();
        xhr.open('GET', 'includes/php_ajax/Show_file_path.php?audio_b64&path=' + encodeURIComponent(filePath), true);
        audioPreviewRequest = xhr;
        xhr.responseType = 'text';
        xhr.onload = function() {
            if (generation !== audioPreviewGeneration) return;
            audioPreviewRequest = null;
            loading("hide");
            if (xhr.readyState === 4 && xhr.status === 200) {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    const base64Audio = response.data.base64Content;
                    const mimeType = getMimeType(response.data.fileExtension);
                    audioPlayer.src = 'data:' + mimeType + ';base64,' + base64Audio;
                    audioPlayer.load();
                    audioPlayer.play();
                } else {
                    show_message('Lỗi khi tìm nạp âm thanh: ' + response.error);
                }
            }
        };
        xhr.onerror = function() {
            if (generation !== audioPreviewGeneration) return;
            audioPreviewRequest = null;
            loading("hide");
            show_message('Yêu cầu phát âm thanh không thành công');
        };
        xhr.send();
    }
</script>

<script>
    //Chatbox
    const select_Element_api_chatbox = document.getElementById('source_chatbot_api');
    let chatbotDeviceListRequest = null;

    function escapeChatboxHtml(value) {
        const node = document.createElement('div');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }

    function sendRequest(message) {
        if (!select_Element_api_chatbox) {
            showMessagePHP('Không tìm thấy danh sách nguồn ChatBot', 3);
            return;
        }
        let selectedValue_api_chatbox = select_Element_api_chatbox.value;
        const selectedOption_api_chatbox = select_Element_api_chatbox.options[select_Element_api_chatbox.selectedIndex];
        const fullName_VBot_api_chatbox = selectedOption_api_chatbox
            ? (selectedOption_api_chatbox.getAttribute('data-full_name_chatbot_api') || 'VBot')
            : 'VBot';
        if (!selectedValue_api_chatbox || selectedValue_api_chatbox.trim() === '') {
            selectedValue_api_chatbox = "<?php echo $URL_API_VBOT; ?>";
        }
        var data = JSON.stringify({
            "type": 3,
            "data": "main_processing",
            "action": "chatbot",
            "session_id": window.vbotChatSession || (window.vbotChatSession = 'webui-' +
                Array.from(crypto.getRandomValues(new Uint32Array(4))).join('-')),
            "value": message
        });
        var xhr = vbotCreateXhr();
        var chatbox = document.getElementById('chatbox');
        var typingIndicator = document.createElement('div');
        var timeout;
        typingIndicator.className = 'typing-indicator';
        typingIndicator.innerHTML = 'Đang xử lý...';
        chatbox.appendChild(typingIndicator);
        xhr.addEventListener("readystatechange", function() {
            if (this.readyState === 4) {
                clearTimeout(timeout);
                typingIndicator.remove();
                if (this.status === 200) {
                    var response;
                    try {
                        response = JSON.parse(this.responseText);
                    } catch (error) {
                        showMessagePHP('ChatBot trả về dữ liệu không hợp lệ', 3);
                        return;
                    }
                    stopAllAudio();
                    var botMessageHTML = '';
                    const safeBotName = escapeChatboxHtml(fullName_VBot_api_chatbox);
                    if (response.success) {
                        var audioUrl = response.message;
                        var audioPattern = /^TTS_Audio.*\.(mp3|ogg|wav)$/i;
                        if (audioPattern.test(audioUrl)) {
                            var audioExtension = audioUrl.split('.').pop();
                            var fullAudioUrl = 'includes/php_ajax/Show_file_path.php?TTS_Audio=' + encodeURIComponent(audioUrl);
                            botMessageHTML =
                                '<div class="message bot-message">' +
                                '<div class="message-time">' + getCurrentTime() + ' [' + safeBotName + ']</div>' +
                                '    <div class="audio-container">' +
                                '         <audio controls>' +
                                '            <source src="' + fullAudioUrl + '" type="audio/' + audioExtension + '">' +
                                '            Your browser does not support the audio element.' +
                                '        </audio>' +
                                '    </div>' +
                                '</div>';
                        } else {
                            botMessageHTML =
                                '<div class="message bot-message">' +
                                '<div class="message-time">' + getCurrentTime() + ' [' + safeBotName + ']</div>' +
                                '    <div>' + escapeChatboxHtml(response.message) + '</div>' +
                                '</div>';
                        }
                        document.getElementById('chatbox').innerHTML += botMessageHTML;
                        saveMessage('bot', response.message, fullName_VBot_api_chatbox);
                        if (flag_mic_recording && isAutoClick_btn_send_msg) {
                            isAutoClick_btn_send_msg = false;
                            Recording_STT();
                        }
                    } else {
                        playSound_default('/assets/sound/default/dong.mp3');
                        var msg_error = "Có lỗi xảy ra. Vui lòng thử lại";
                        var errorMessageHTML =
                            '<div class="message bot-message">' +
                            '<div class="message-time">' + getCurrentTime() + ' [' + safeBotName + ']</div>' +
                            '<div>' + msg_error + '</div>' +
                            '</div>';
                        document.getElementById('chatbox').innerHTML += errorMessageHTML;
                        saveMessage('bot', msg_error, fullName_VBot_api_chatbox);
                        if (flag_mic_recording && isAutoClick_btn_send_msg) {
                            isAutoClick_btn_send_msg = false;
                            Recording_STT();
                        }
                    }
                    setTimeout(scrollToBottom, 100);
                } else {
                    flag_mic_recording = false;
                    isAutoClick_btn_send_msg = false;
                    playSound_default('/assets/sound/default/dong.mp3');
                    var msg_error = "Có vẻ VBot đang không phản hồi, vui lòng thử lại.";
                    var failureMessageHTML =
                        '<div class="message bot-message">' +
                        '<div class="message-time">' + getCurrentTime() + ' [' + escapeChatboxHtml(fullName_VBot_api_chatbox) + ']</div>' +
                        '    <div>' + msg_error + '</div>' +
                        '</div>';
                    document.getElementById('chatbox').innerHTML += failureMessageHTML;
                    saveMessage('bot', msg_error, fullName_VBot_api_chatbox);
                }
            }
        });
        //Nếu là chatbot trên thiết bị hiện tại
        if (selectedValue_api_chatbox === '/vbot_api_external/' || selectedValue_api_chatbox === '<?php echo $URL_API_VBOT; ?>') {
            xhr.open("POST", "<?php echo $URL_API_VBOT; ?>");
            xhr.setRequestHeader("Content-Type", "application/json");
            xhr.send(data);
            timeout = setTimeout(function() {
                typingIndicator.innerHTML = 'Vui lòng chờ thêm...';
                timeout = setTimeout(function() {
                    var msg_error = "Có vẻ bot đang không phản hồi, vui lòng thử lại";
                    typingIndicator.innerHTML = msg_error;
                    saveMessage('bot', msg_error, fullName_VBot_api_chatbox);
                }, 13000);
            }, 7000);

        }
        //Nếu chatbot ánh xạ tới thiết bị khác
        else {
            const requestBody = new URLSearchParams();
            requestBody.set('vbot_chatbox', '1');
            requestBody.set('session_id', window.vbotChatSession);
            requestBody.set('ip_port', selectedValue_api_chatbox);
            requestBody.set('text', message);
            requestBody.set('csrf_token', window.VBOT_CSRF_TOKEN || '');
            xhr.open("POST", 'includes/php_ajax/Check_Connection.php');
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
            xhr.send(requestBody.toString());
            timeout = setTimeout(function() {
                typingIndicator.innerHTML = 'Vui lòng chờ thêm...';
                timeout = setTimeout(function() {
                    var msg_error = "Có vẻ bot đang không phản hồi, vui lòng thử lại";
                    typingIndicator.innerHTML = msg_error;
                    saveMessage('bot', msg_error, fullName_VBot_api_chatbox);
                }, 13000);
            }, 7000);

        }
    }
    // Xử lý sự kiện khi nhấn nút gửi
    const sendButton = document.getElementById('send_button_chatbox');
    if (sendButton) {
        sendButton.addEventListener('click', function() {
            if (!isAutoClick_btn_send_msg) {
                flag_mic_recording = false;
                isAutoClick_btn_send_msg = false;
            }
            const selectedOption_api_chatbox = select_Element_api_chatbox.options[select_Element_api_chatbox.selectedIndex];
            const fullName_VBot_api_chatbox = selectedOption_api_chatbox.getAttribute('data-full_name_chatbot_api');
            const userInput = document.getElementById('user_input_chatbox');
            const message = userInput?.value.trim();
            if (message) {
                const userMessageHTML =
                    '<div class="message user-message">' +
                    '<div class="message-time">' + getCurrentTime() + ' [' + escapeChatboxHtml(fullName_VBot_api_chatbox) + ']</div>' +
                    '    <div>' + escapeChatboxHtml(message) + '</div>' +
                    '</div>';
                const chatbox = document.getElementById('chatbox');
                if (chatbox) {
                    chatbox.innerHTML += userMessageHTML;
                }
                saveMessage('user', message, fullName_VBot_api_chatbox);
                sendRequest(message);
                if (userInput) userInput.value = '';
                setTimeout(scrollToBottom, 100);
            }
        });
    }

    //Xử lý sự kiện nhấn Enter
    const inputChatbox = document.getElementById('user_input_chatbox');
    const sendBtnChatbox = document.getElementById('send_button_chatbox');
    if (inputChatbox && sendBtnChatbox) {
        inputChatbox.addEventListener('keypress', function(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                flag_mic_recording = false;
                isAutoClick_btn_send_msg = false;
                sendBtnChatbox.click();
            }
        });
    }

    //thu âm từ Microphone
    let activeRecording = null;
    function Recording_STT(stop_rec = 'vbot') {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            show_message('Trình duyệt của bạn không hỗ trợ nhận diện giọng nói');
            return;
        }
        if (stop_rec === 'stop') {
            flag_mic_recording = false;
            isAutoClick_btn_send_msg = false;
            if (activeRecording) {
                activeRecording.stop();
                activeRecording = null;
            }
            return;
        }
        const recognition = new SpeechRecognition();
        activeRecording = recognition;
        recognition.lang = 'vi-VN';
        recognition.interimResults = true; //Hiển thị kết quả tạm thời
        recognition.continuous = false; //tự động phát hiện kết thúc câu
        const inputField = document.getElementById('user_input_chatbox');
        const sendButton = document.getElementById('send_button_chatbox');
        const animationDiv = document.getElementById('Recording_STT_mic_animation');
        playSound_default('/assets/sound/default/ding.mp3');
        //Nếu 10 giây không có giọng nói thì tắt Mic
        let timeoutId = setTimeout(() => {
            recognition.stop();
        }, 10000);
        recognition.onresult = function(event) {
            flag_mic_recording = true;
            isAutoClick_btn_send_msg = false;
            let transcript = '';
            for (let i = event.resultIndex; i < event.results.length; i++) {
                transcript += event.results[i][0].transcript;
            }
            inputField.value = transcript;
            clearTimeout(timeoutId);
        };
        recognition.onerror = function(event) {
            animationDiv.style.display = 'none';
            if (event.error === 'no-speech' || event.error === 'aborted') {
                flag_mic_recording = false;
                isAutoClick_btn_send_msg = false;
                showMessagePHP('Không có giọng nói được truyền vào', 6);
            } else if (event.error === 'not-allowed') {
                flag_mic_recording = false;
                isAutoClick_btn_send_msg = false;
                show_message('Sử Dụng Microphone Thất bại, Kết nối WebUI VBot cần được truy cập bằng (Doamin, Tên Miền) và bảo mật bằng https, Điều này khiến trình duyệt chặn truy cập vào Microphone vì kết nối không phải là https: ' + event.error);
            } else {
                flag_mic_recording = false;
                isAutoClick_btn_send_msg = false;
                show_message('Lỗi nhận diện giọng nói: ' + event.error);
            }
            clearTimeout(timeoutId);
        };
        recognition.onend = function() {
            if (activeRecording === recognition) activeRecording = null;
            animationDiv.style.display = 'none';
            if (sendButton && flag_mic_recording) {
                isAutoClick_btn_send_msg = true;
                sendButton.click();
            } else {
                flag_mic_recording = false;
                isAutoClick_btn_send_msg = false;
                playSound_default('/assets/sound/default/dong.mp3');
                if (!sendButton) {
                    show_message('Lỗi, Không tìm thấy nút gửi tin nhắn: send_button_chatbox');
                }
            }
            clearTimeout(timeoutId);
        };
        animationDiv.style.display = 'flex';
        flag_mic_recording = true;
        isAutoClick_btn_send_msg = false;
        recognition.start();
    }

    //Hiển thị thiết bị chạy VBot vào thẻ select chatbot
    function fetchAndPopulateDevices_chatbot() {
        const selectElement = document.getElementById('source_chatbot_api');
        if (!selectElement) {
            return;
        }
        const url = 'includes/php_ajax/Show_file_path.php?read_file_path&file=<?= rawurlencode($directory_path . "/includes/other_data/VBot_Server_Data/VBot_Devices_Network.json") ?>&_=' + Date.now();
        if (chatbotDeviceListRequest && chatbotDeviceListRequest.readyState !== 4) {
            chatbotDeviceListRequest.abort();
        }
        const previousValue = selectElement.value;
        const xhr = vbotCreateXhr();
        chatbotDeviceListRequest = xhr;
        selectElement.disabled = true;
        xhr.open('GET', url, true);
        xhr.onload = function() {
            if (xhr.status >= 200 && xhr.status < 300) {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (!data.success) {
                        showMessagePHP(data.message || 'Không thể tải danh sách thiết bị VBot', 3);
                        selectElement.disabled = false;
                        return;
                    }
                    if (!data.data || !Array.isArray(data.data)) {
                        showMessagePHP('Danh sách thiết bị VBot không đúng định dạng', 3);
                        selectElement.disabled = false;
                        return;
                    }
                    const serverIp = '<?php echo $serverIp; ?>';
                    while (selectElement.options.length > 1) {
                        selectElement.remove(1);
                    }
                    const knownDevices = new Set();
                    data.data.forEach(device => {
                        const ipAddress = String(device && device.ip_address || '').trim();
                        const port = Number(device && device.port_api);
                        const userName = String(device && device.user_name || '').trim();
                        const validIpv4 = /^(?:\d{1,3}\.){3}\d{1,3}$/.test(ipAddress)
                            && ipAddress.split('.').every(part => Number(part) >= 0 && Number(part) <= 255);
                        const deviceKey = ipAddress + ':' + port;
                        if (ipAddress !== serverIp && validIpv4 && Number.isInteger(port) && port >= 1 && port <= 65535 && !knownDevices.has(deviceKey)) {
                            knownDevices.add(deviceKey);
                            const option = document.createElement('option');
                            option.value = 'http://' + ipAddress + ':' + port + '/';
                            option.text = userName || deviceKey;
                            option.setAttribute('data-full_name_chatbot_api', userName || deviceKey);
                            selectElement.appendChild(option);
                        }
                    });
                    if (Array.from(selectElement.options).some(option => option.value === previousValue)) {
                        selectElement.value = previousValue;
                    }
                } catch (e) {
                    showMessagePHP('Lỗi: Không thể phân tích JSON - ' + e.message, 5);
                }
            } else {
                showMessagePHP('Lỗi lấy dữ liệu các Loa VBot trong cùng lớp mạng: HTTP status ' + xhr.status, 5);
            }
            selectElement.disabled = false;
        };
        xhr.onerror = function() {
            selectElement.disabled = false;
            showMessagePHP('Lỗi khi gửi yêu cầu lấy dữ liệu các loa chạy VBot trong cùng lớp mạng', 5);
        };
        xhr.onabort = function() {
            if (chatbotDeviceListRequest === xhr) {
                selectElement.disabled = false;
            }
        };
        xhr.send();
    }

//Hàm gửi yêu cầu tới Command.php
function command_php(command_line, reload_page = null) {
    const allowedCommands = [
        'hub_status', 'hub_check', 'hub_logs', 'hub_start', 'hub_stop', 'hub_restart', 'hub_enable', 'hub_disable', 'hub_usb_logs', 'hub_web_start', 'hub_web_stop', 'hub_web_restart', 'hub_web_logs', 'hub_install',
        'chmod_vbot', 'repair_vbot_scan', 'owner_vbot', 'apache_restart', 'restart_alsa', 'reload_services',
        'serial_getty_ttyS0_start', 'serial_getty_ttyS0_stop',
        'serial_getty_ttyS0_enable', 'serial_getty_ttyS0_disable', 'reboot_os',
        'fix_asound_airplay', 'ifconfig_os', 'lscpu_os', 'hostnamectl_os',
        'kiem_tra_bo_nho', 'kiem_tra_dung_luong', 'logs_apache2',
        'list_systemctl_enabled', 'os_image_created', 'sudo_alsactl_store',
        'Stop_Service_Unnecessary_Processes', 'pip_show_all_lib',
        'pvporcupine_info', 'picovoice_info', 'alsamixer_soundcard_start',
        'alsamixer_soundcard_stop', 'alsamixer_soundcard_enable', 'alsamixer_soundcard_disable',
        'alsamixer_soundcard_status',
        'auto_start', 'auto_stop', 'auto_restart', 'auto_enable', 'auto_disable', 'auto_status',
        'restart_auto_wifi', 'enable_auto_wifi', 'logs_auto_wifi', 'status_auto_wifi',
        'start_btwifiset', 'stop_btwifiset', 'restart_btwifiset', 'enable_btwifiset', 'disabled_btwifiset',
        'logs_btwifiset', 'status_btwifiset', 'pass_crypto_btwifiset',
        'start_vbot_bluetooth_agent', 'stop_vbot_bluetooth_agent', 'restart_vbot_bluetooth_agent',
        'enable_vbot_bluetooth_agent', 'disabled_vbot_bluetooth_agent',
        'status_vbot_bluetooth_agent', 'logs_vbot_bluetooth_agent',
        'start_bluealsa', 'stop_bluealsa', 'restart_bluealsa', 'enable_bluealsa', 'disabled_bluealsa',
        'status_bluealsa', 'logs_bluealsa',
        'start_airplay', 'stop_airplay', 'restart_airplay', 'enable_airplay', 'disabled_airplay',
        'logs_airplay', 'status_airplay', 'version_airplay',
        'cloudflared_tunnel_start', 'cloudflared_tunnel_stop', 'cloudflared_tunnel_enable',
        'cloudflared_tunnel_disable', 'cloudflared_tunnel_status', 'cloudflared_tunnel_list',
        'save_asound_to_alsamixer', 'alsamixer_asound_to_alsamixer', 'update_btwifiset_py',
        'fix_airplay_services', 'install_bluetooth_agent_py', 'install_bthelper', 'install_bluealsa',
        'install_bluetooth_agent_service', 'install_bluetooth_config_main', 'fix_bluetooth_default',
        'check_version_picovoice_porcupine', 'list_time_zones', 'check_time_zones', 'fix_time_zones',
        'config_auto', 'auto_wifi_manager_only', 'auto_wifi_manager_and_speaker_ip',
        'enabled_vbot_api_external', 'disable_vbot_api_external',
        'install_picovoice', 'install_porcupine', 'set_time_zones', 'submit_rename_airplay',
        'reset_homekit_pairing', 'enable_firstboot_resize', 'expand_rootfs_reboot'
    ];
    if (allowedCommands.indexOf(command_line) === -1) {
        show_message('Thao tác không được hỗ trợ.');
        return;
    }
    if (command_line === 'reboot_os' && !confirm('Bạn có chắc chắn muốn khởi động lại hệ thống VBot?')) {
        return;
    }
    if (command_line === 'expand_rootfs_reboot'
        && !confirm('Hãy sao lưu dữ liệu và giữ nguồn ổn định. VBot sẽ mở rộng phân vùng gốc trên Armbian hoặc Raspberry Pi OS, có thể cài cloud-guest-utils và sẽ khởi động lại sau 3 giây nếu thành công. Tiếp tục?')) {
        return;
    }
    if (command_line === 'fix_asound_airplay'
        && !confirm('Bạn có chắc chắn muốn sao lưu và khôi phục file /etc/asound.conf?')) {
        return;
    }
    if (command_line === 'Stop_Service_Unnecessary_Processes'
        && !confirm('Tác vụ này sẽ tắt các service không cần thiết và khởi động lại VBot. Bạn có chắc chắn muốn tiếp tục?')) {
        return;
    }
    if (command_line === 'reset_homekit_pairing'
        && !confirm('Thao tác này sẽ sao lưu và đặt lại dữ liệu ghép đôi HomeKit trên loa hiện tại. Loa sẽ phải được thêm lại vào ứng dụng Nhà. Bạn có chắc chắn muốn tiếp tục?')) {
        return;
    }
    const fileChangeActions = [
        'hub_start', 'hub_stop', 'hub_restart', 'hub_enable', 'hub_disable', 'hub_web_start', 'hub_web_stop', 'hub_web_restart', 'hub_install',
        'alsamixer_asound_to_alsamixer', 'update_btwifiset_py', 'fix_airplay_services',
        'install_bluetooth_agent_py', 'install_bthelper', 'install_bluealsa',
        'install_bluetooth_agent_service', 'install_bluetooth_config_main', 'fix_bluetooth_default', 'fix_time_zones',
        'config_auto', 'auto_wifi_manager_only', 'auto_wifi_manager_and_speaker_ip',
        'enabled_vbot_api_external', 'disable_vbot_api_external', 'install_picovoice', 'install_porcupine',
        'reset_homekit_pairing'
    ];
    if (fileChangeActions.indexOf(command_line) !== -1
        && !confirm(command_line === 'hub_install'
            ? 'Dừng VBot trước khi cài lần đầu. Thao tác này sẽ cài lại hai dịch vụ và đặt PCM stereo Hub về 0 dB. Tiếp tục?'
            : ['hub_stop', 'hub_restart'].includes(command_line)
                ? 'Điều khiển USB và WebUI Hub sẽ bị ngắt. Tiếp tục?'
                : 'Thao tác này sẽ thay đổi file hoặc service hệ thống. Bạn có chắc chắn muốn tiếp tục?')) {
        return;
    }
    loading('show');
    const writeCommandLog = function(logText) {
        const logTextarea = document.getElementById('textarea_log_command');
        if (!logTextarea || typeof logText !== 'string' || logText.length === 0) {
            return;
        }
        logTextarea.value = logText;
        logTextarea.scrollTop = logTextarea.scrollHeight;
    };
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Command_Ajax.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onload = function() {
        loading('hide');
        let response;
        try {
            response = JSON.parse(xhr.responseText);
        } catch (error) {
            show_message('Máy chủ trả về dữ liệu không phải JSON (HTTP ' + xhr.status + ').');
            return;
        }
        if (xhr.status >= 200 && xhr.status < 300 && response.success === true) {
            writeCommandLog(response.command_log || response.data || '');
            if (false && response.display === 'modal') {
                const escapeHtml = function(value) {
                    return String(value).replace(/[&<>"']/g, function(character) {
                        return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;'}[character];
                    });
                };
                show_message(
                    '<div class="text-start"><h6>' + escapeHtml(response.message || 'Kết quả') + '</h6>'
                    + '<pre class="mb-0" style="white-space:pre-wrap;max-height:65vh;overflow:auto">'
                    + escapeHtml(response.data || 'Không có dữ liệu.') + '</pre></div>'
                );
                return;
            }
            showMessagePHP(response.message || 'Thao tác thành công.', 5);
            if (command_line === 'fix_bluetooth_default') {
                show_message('Đã hoàn tất sửa cấu hình Bluetooth. Vui lòng khởi động lại loa VBot để các thay đổi cấu hình được áp dụng đầy đủ. Hệ thống không tự khởi động lại.');
                return;
            }
            if (reload_page === true) {
                window.setTimeout(function() {
                    location.reload();
                }, 500);
            }
            return;
        }
        show_message(response.message || ('Không thể xử lý yêu cầu (HTTP ' + xhr.status + ').'));
    };
    xhr.onerror = function() {
        loading('hide');
        show_message('Lỗi: Không thể kết nối tới máy chủ.');
    };
    let requestData = 'action=' + encodeURIComponent(command_line);
    if (command_line === 'install_picovoice') {
        const versionInput = document.querySelector('[name="versions_picovoice_install"]');
        requestData += '&version_picovoice=' + encodeURIComponent(versionInput ? versionInput.value : '');
    } else if (command_line === 'install_porcupine') {
        const versionInput = document.querySelector('[name="versions_porcupine_install"]');
        requestData += '&version_porcupine=' + encodeURIComponent(versionInput ? versionInput.value : '');
    } else if (command_line === 'set_time_zones') {
        const timezoneInput = document.querySelector('[name="show_lits_timezone"]');
        requestData += '&timezone=' + encodeURIComponent(timezoneInput ? timezoneInput.value : '');
    } else if (command_line === 'submit_rename_airplay') {
        const airplayNameInput = document.querySelector('[name="airplay_name_change"]');
        requestData += '&airplay_name=' + encodeURIComponent(airplayNameInput ? airplayNameInput.value : '');
    }
    if (command_line === 'reboot_os'
        || command_line === 'expand_rootfs_reboot'
        || command_line === 'fix_asound_airplay'
        || command_line === 'Stop_Service_Unnecessary_Processes'
        || fileChangeActions.indexOf(command_line) !== -1) {
        requestData += '&confirmed=1';
    }
    xhr.send(requestData);
}

<?php if (in_array($webui_page_name, $webui_media_pages, true)) { ?>
    //Gửi yêu cầu phát nhạc playlist bằng thông tin tệp json
    function play_playlist_json_path(url_json_file) {
        loading('show');
        var xhr = vbotCreateXhr();
        xhr.open("POST", "<?php echo $URL_API_VBOT; ?>", true);
        xhr.setRequestHeader("Content-Type", "application/json");
        var data = JSON.stringify({
            "type": 1,
            "data": "media_control",
            "action": "play_list",
            "source_playlist": "json",
            "json_file": url_json_file
        });
        xhr.onerror = function() {
            loading('hide');
            show_message("Lỗi kết nối: Không thể thực hiện yêu cầu.");
        };
        xhr.addEventListener("readystatechange", function() {
            if (this.readyState === 4) {
                loading('hide');
                try {
                    var response = JSON.parse(this.responseText);
                    if (response.success) {
                        showMessagePHP("Thông báo: " + response.message, 3);
                    } else {
                        show_message("Lỗi: " + response.message);
                    }
                } catch (error) {
                    show_message("Lỗi xử lý JSON hoặc phản hồi không hợp lệ: " + error);
                }
            }
        });
        xhr.send(data);
    }

    //Tải xuống bài hát Zingmp3
    function dowload_ZingMP3_ID(zing_id, zing_name) {
        loading("show");
        var xhr = vbotCreateXhr();
        var url = 'includes/php_ajax/Media_Player_Search.php?ZingMP3_GetLink&Zing_ID=' + zing_id;
        xhr.open('GET', url, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success == true) {
                        vbotFetchWithTimeout(data.url, {}, 180000)
                            .then(response => {
                                loading("hide");
                                if (!response.ok) {
                                    show_message('Lỗi xảy ra, không thể tải file âm thanh từ ZingMP3');
                                }
                                return response.blob();
                            })
                            .then(blob => {
                                const url = window.URL.createObjectURL(blob);
                                const a = document.createElement('a');
                                a.href = url;
                                a.download = zing_name + '.mp3';
                                document.body.appendChild(a);
                                a.click();
                                document.body.removeChild(a);
                                window.URL.revokeObjectURL(url);
                                loading("hide");
                                showMessagePHP('Đã tải xuống file âm thanh từ ZingMP3: ' + zing_name + '.mp3', 5);
                            })
                            .catch(error => {
                                loading("hide");
                                show_message('Lỗi, Không thể tải file âm thanh từ Zingmp3:' + error);
                            });
                    } else {
                        loading("hide");
                        show_message('Yêu cầu không thành công, Không lấy được link để tải xuống hoặc bạn có thể thử lại');
                    }
                } catch (e) {
                    loading("hide");
                    show_message('Lỗi phân tích cú pháp JSON:' + e);
                }
            } else if (xhr.readyState === 4) {
                loading("hide");
                show_message('Lỗi tìm nạp dữ liệu:' + xhr.status);
            }
        };
        xhr.send();
    }

    //Tải Nhạc ZingMP3 Vào Thư Mục Local
    function download_zingMp3_to_local(IDzing, songName) {
        if (!IDzing || !songName) {
            show_message('Lỗi: ID Zing hoặc tên bài hát không được để trống.');
        }
        loading("show");
        var xhr = vbotCreateXhr();
        var url_get_link = 'includes/php_ajax/Media_Player_Search.php?ZingMP3_GetLink&Zing_ID=' + encodeURIComponent(IDzing);
        xhr.open('GET', url_get_link, true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState === 4 && xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success == true) {
                        var xhr2 = vbotCreateXhr();
                        xhr2.open('POST', 'includes/php_ajax/Media_Player_Search.php', true);
                        xhr2.setRequestHeader('Content-Type', 'application/json');
                        xhr2.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
                        xhr2.onreadystatechange = function() {
                            if (xhr2.readyState === 4) {
                                loading("hide");
                                if (xhr2.status === 200) {
                                    try {
                                        var data2 = JSON.parse(xhr2.responseText);
                                        if (data2.success) {
                                            showMessagePHP(data2.message, 5);
                                        } else {
                                            show_message('Lỗi: ' + data2.message);
                                        }
                                    } catch (e) {
                                        show_message('Lỗi phân tích JSON: ' + e.message);
                                    }
                                } else {
                                    show_message('Lỗi HTTP: ' + xhr2.status);
                                }
                            }
                        };
                        var postData = JSON.stringify({
                            zing_download_mp3_to_local: {
                                url: data.url,
                                name: songName
                            }
                        });
                        try {
                            xhr2.send(postData);
                        } catch (error) {
                            loading("hide");
                            show_message('Lỗi gửi yêu cầu: ' + error.message);
                        }
                    } else {
                        loading("hide");
                        show_message('Yêu cầu không thành công, Không lấy được link để tải xuống hoặc bạn có thể thử lại');
                    }
                } catch (e) {
                    loading("hide");
                    show_message('Lỗi phân tích cú pháp JSON: ' + e);
                }
            } else if (xhr.readyState === 4) {
                loading("hide");
                show_message('Lỗi tìm nạp dữ liệu: ' + xhr.status);
            }
        };
        xhr.send();
    }

    //Tải file MP3 từ URL vào thư mục local trên server
    function download_Link_url_to_local(url_audio, songName) {
        if (!url_audio || !songName) {
            show_message('Lỗi: URL âm thanh hoặc tên bài hát không được để trống.');
            return;
        }
        songName = songName.replace(/\.mp3$/i, '');
        loading("show");
        var xhr2 = vbotCreateXhr();
        xhr2.open('POST', 'includes/php_ajax/Media_Player_Search.php', true);
        xhr2.setRequestHeader('Content-Type', 'application/json');
        xhr2.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
        xhr2.onreadystatechange = function() {
            if (xhr2.readyState === 4) {
                loading("hide");
                if (xhr2.status === 200) {
                    if (!xhr2.responseText) {
                        show_message('Lỗi: Phản hồi rỗng từ server');
                        return;
                    }
                    try {
                        var data2 = JSON.parse(xhr2.responseText);
                        if (data2.success) {
                            showMessagePHP(data2.message, 5);
                        } else {
                            show_message('Lỗi: ' + data2.message);
                        }
                    } catch (e) {
                        show_message('Lỗi phân tích JSON: ' + e.message);
                    }
                } else {
                    show_message('Lỗi HTTP: ' + xhr2.status);
                }
            }
        };
        var postData = JSON.stringify({
            zing_download_mp3_to_local: {
                url: url_audio,
                name: songName
            }
        });
        try {
            xhr2.send(postData);
        } catch (error) {
            loading("hide");
            show_message('Lỗi gửi yêu cầu: ' + error.message);
        }
    }

	//Tải lên file json playlist
	function uploadFile_PlayList(tab) {
		var fileInput = document.getElementById("fileInput_PlayList");
		var file = fileInput.files[0];
		if (!file) {
			show_message("Cần chọn file .json PlayList để tải lên!");
			return;
		}
		if ((document.getElementById('playlist-import-mode')?.value === 'new') && !document.getElementById('playlist-import-new-name')?.value?.trim()) {
			show_message('Hãy nhập tên PlayList mới');
			return;
		}
		loading("show");
		var formData = new FormData();
		formData.append("json_file_playlist", "1");
		formData.append("select_json_file_playlist", file);
		formData.append("playlist_id", typeof selectedPlaylistId !== 'undefined' ? (selectedPlaylistId || '') : '');
		formData.append("import_mode", document.getElementById('playlist-import-mode')?.value || 'overwrite');
		formData.append("new_playlist_name", document.getElementById('playlist-import-new-name')?.value?.trim() || '');
		var xhr = vbotCreateXhr();
		xhr.open("POST", "includes/php_ajax/Upload_file_path.php", true);
		xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
		xhr.onreadystatechange = function () {
			if (xhr.readyState === 4) {
				try {
					var res = JSON.parse(xhr.responseText);
					if (res.success) {
						loading("hide");
						if (res.playlist_id && typeof selectedPlaylistId !== 'undefined') selectedPlaylistId = res.playlist_id;
						showMessagePHP(res.message, 5);
						if (tab === "index.php"){
							loadPlayList();
						}
					}
					else {
						loading("hide");
						show_message('Lỗi tải lên: ' + res.message);
					}
				} catch (e) {
					loading("hide");
					show_message('Tải lên thất bại, lỗi xảy ra: ' + xhr.responseText);
				}
			}
		};
		xhr.send(formData);
	}
<?php } ?>
</script>
<script>
    //Kiểm tra điều kiện và thông báo cập nhật
    <?php if ($webui_page_name === 'Update.php' || !empty($Config['backup_upgrade']['advanced_settings']['automatically_check_for_updates'])) { ?>
        window.webuiUpdateConfig = {
            auto: <?php echo !empty($Config['backup_upgrade']['advanced_settings']['automatically_check_for_updates']) ? 'true' : 'false'; ?>,
            items: [
                {
                    label: 'WebUI',
                    title: 'Cập nhật chương trình VBot',
                    target: 'Update.php',
                    localUrl: <?php echo json_encode(
                        'includes/php_ajax/Show_file_path.php?read_file_path&file='
                        .$HTML_VBot_Offline.'/Version.json',
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                    ); ?>,
                    remoteUrl: <?php echo json_encode(
                        'https://api.github.com/repos/'.$git_username.'/'.$git_repository
                        .'/contents/html/Version.json?ref='.rawurlencode(vbotDefaultUpdateBranch($Config ?? null)),
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                    ); ?>
                },
                {
                    label: 'VBot',
                    title: 'Cập nhật chương trình VBot',
                    target: 'Update.php',
                    localUrl: <?php echo json_encode(
                        'includes/php_ajax/Show_file_path.php?read_file_path&file='
                        .$VBot_Offline.'Version.json',
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                    ); ?>,
                    remoteUrl: <?php echo json_encode(
                        'https://api.github.com/repos/'.$git_username.'/'.$git_repository
                        .'/contents/Version.json?ref='.rawurlencode(vbotDefaultUpdateBranch($Config ?? null)),
                        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
                    ); ?>
                }
            ]
        };
        window.addEventListener('load', function() {
            if (!window.location.href.includes("Login.php")) {
                var script = document.createElement('script');
                script.src = 'assets/js/webui-updates.js?v=<?php echo (int)filemtime(__DIR__.'/assets/js/webui-updates.js'); ?>';
                script.onerror = function() {
                    showMessagePHP('Không thể tải module kiểm tra cập nhật', 3);
                };
                document.head.appendChild(script);
            }
        });
    <?php } ?>
</script>

<script>
    window.webuiVbotClientConfig = {
        devicesFilePath: <?php
            echo json_encode(
                $directory_path.'/includes/other_data/VBot_Server_Data/VBot_Devices_Network.json',
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
        ?>
    };
    window.loadWebuiVbotClientModule = function() {
        if (window.webuiVbotClientModulePromise) {
            return window.webuiVbotClientModulePromise;
        }
        window.webuiVbotClientModulePromise = new Promise(function(resolve, reject) {
            var script = document.createElement('script');
            script.src = 'assets/js/webui-vbot-client.js?v=<?php echo rawurlencode((string)$Cache_UI_Ver); ?>&m=<?php echo (int)@filemtime(__DIR__ . '/assets/js/webui-vbot-client.js'); ?>';
            script.onload = resolve;
            script.onerror = function() {
                window.webuiVbotClientModulePromise = null;
                show_message('Không thể tải module quản lý VBot Client');
                reject(new Error('Không thể tải webui-vbot-client.js'));
            };
            document.head.appendChild(script);
        });
        return window.webuiVbotClientModulePromise;
    };
    window.runWebuiVbotClientAction = function(actionName) {
        var actionArguments = Array.prototype.slice.call(arguments, 1);
        return window.loadWebuiVbotClientModule().then(function() {
            if (typeof window[actionName] !== 'function') {
                throw new Error('Không tìm thấy chức năng: ' + actionName);
            }
            return window[actionName].apply(window, actionArguments);
        }).catch(function(error) {
            show_message('Lỗi module VBot Client: ' + error.message);
        });
    };

    window.webuiLogConfig = {
        apiUrl: <?php echo json_encode($URL_API_VBOT, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>,
        errorLogUrl: <?php echo json_encode(
            'includes/php_ajax/Show_file_path.php?read_file_path=1&file=' . rawurlencode($VBot_Offline . 'resource/log/Vbot_error.log'),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        ); ?>,
        errorLogPath: <?php echo json_encode($VBot_Offline . 'resource/log/Vbot_error.log', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>,
        fileActionUrl: 'includes/php_ajax/Show_file_path.php',
        fileDownloadUrl: 'includes/php_ajax/Download_file_path.php',
        csrfToken: window.VBOT_CSRF_TOKEN || ''
    };
    window.loadWebuiLogModule = function() {
        if (window.webuiLogModulePromise) {
            return window.webuiLogModulePromise;
        }
        window.webuiLogModulePromise = new Promise(function(resolve, reject) {
            var script = document.createElement('script');
            script.src = 'assets/js/webui-logs.js?v=<?php echo rawurlencode((string)$Cache_UI_Ver); ?>&m=<?php echo (int)@filemtime(__DIR__ . "/assets/js/webui-logs.js"); ?>';
            script.onload = resolve;
            script.onerror = function() {
                window.webuiLogModulePromise = null;
                show_message('Không thể tải module xem logs');
                reject(new Error('Không thể tải webui-logs.js'));
            };
            document.head.appendChild(script);
        });
        return window.webuiLogModulePromise;
    };
    window.openWebuiErrorLog = function(forceReload) {
        return window.loadWebuiLogModule().then(function() {
            if (typeof window.loadVbotErrorLog === 'function') {
                return window.loadVbotErrorLog(forceReload === true);
            }
            // Có thể trình duyệt đang giữ module logs của phiên bản cũ. Nạp lại
            // một lần với cache-buster thay vì buộc người dùng xóa cache.
            window.webuiLogModulePromise = null;
            return new Promise(function(resolve, reject) {
                var script = document.createElement('script');
                script.src = 'assets/js/webui-logs.js?v=<?php echo rawurlencode((string)$Cache_UI_Ver); ?>&reload=' + Date.now();
                script.onload = function() {
                    if (typeof window.loadVbotErrorLog !== 'function') {
                        reject(new Error('Module đọc Vbot_error.log chưa sẵn sàng'));
                        return;
                    }
                    window.loadVbotErrorLog(forceReload === true);
                    resolve();
                };
                script.onerror = function() {
                    reject(new Error('Không thể tải lại module logs'));
                };
                document.head.appendChild(script);
            });
        }).catch(function(error) {
            show_message('Không thể đọc Vbot_error.log: ' + error.message);
        });
    };
    document.addEventListener('change', function(event) {
        if (
            event.target
            && (event.target.id === 'fetchLogsCheckbox' || event.target.id === 'fetchLogsCheckbox_Head')
            && typeof window.initLogViewer !== 'function'
        ) {
            window.loadWebuiLogModule();
        }
    }, true);

    //Tránh khung cuộn ngang mobile cắt mất dropdown Thông báo/Power/Avatar.
    document.addEventListener('show.bs.dropdown', function(event) {
        var headerBar = event.target && event.target.closest('#vbot_header_bar');
        var iconRow = headerBar && headerBar.querySelector(':scope > ul');
        if (iconRow) {
            iconRow.classList.add('vbot-header-dropdown-open');
        }
    });
    document.addEventListener('hidden.bs.dropdown', function(event) {
        var headerBar = event.target && event.target.closest('#vbot_header_bar');
        var iconRow = headerBar && headerBar.querySelector(':scope > ul');
        if (iconRow && !headerBar.querySelector('.dropdown-menu.show')) {
            iconRow.classList.remove('vbot-header-dropdown-open');
        }
    });

	//Tìm kiếm dữ liệu trong nội dung chính của trang.
	document.addEventListener('DOMContentLoaded', function() {
	  const input = document.getElementById('searchInput');
	  const dropdown = document.getElementById('searchResults');
	  const clearButton = document.getElementById('searchInputClear');
	  const searchBar = input && input.closest('.search-bar');
	  if (!input || !dropdown || !searchBar) return;
	  let searchResults = [];
	  let activeResultIndex = -1;
	  let searchTimer = null;
	  const SEARCH_DEBOUNCE_MS = 140;

	  const normalizeSearchText = function(value) {
		return String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '')
		  .replace(/đ/g, 'd').replace(/Đ/g, 'D')
		  .toLowerCase().replace(/\s+/g, ' ').trim();
	  };
	  const closeSearchResults = function() {
		dropdown.classList.remove('show');
		input.setAttribute('aria-expanded', 'false');
		input.removeAttribute('aria-activedescendant');
		activeResultIndex = -1;
	  };
	  const elementSearchText = function(element) {
		let text = String(element.textContent || '');
		if (element.matches('input, textarea')) {
		  text += ' ' + String(element.value || '') + ' ' + String(element.placeholder || '');
		} else if (element.matches('select')) {
		  text += ' ' + Array.from(element.selectedOptions || []).map(function(option) { return option.textContent || ''; }).join(' ');
		}
		return text.replace(/\s+/g, ' ').trim();
	  };
	  const isExcludedSearchElement = function(element) {
		return Boolean(element.closest(
		  '#config-toolbar, #scheduler-toolbar, #hass-custom-toolbar, .modal, template, script, style, [hidden], .d-none'
		));
	  };
	  const findSectionHeading = function(element) {
		const card = element.closest('.card');
		if (card) {
		  return card.querySelector(':scope > .card-body > .card-title') || card.querySelector('.card-title');
		}
		const section = element.closest('section, main');
		return section ? section.querySelector('h1, h2, h3, h4, h5, h6') : null;
	  };
	  const findElementsWithText = function(keyword) {
		const root = document.querySelector('main#main') || document.querySelector('main') || document.body;
		const normalizedKeyword = normalizeSearchText(keyword);
		const seen = new Set();
		searchResults = [];
		const selector = 'h1, h2, h3, h4, h5, h6, label, button, a, td, th, p, li, input, textarea, select, .card-title, .list-group-item, .alert';
		root.querySelectorAll(selector).forEach(function(element) {
		  if (isExcludedSearchElement(element)) return;
		  const visibleText = elementSearchText(element);
		  if (!visibleText || !normalizeSearchText(visibleText).includes(normalizedKeyword)) return;
		  const heading = findSectionHeading(element);
		  const headingText = heading ? String(heading.textContent || '').replace(/\s+/g, ' ').trim() : '';
		  const uniqueKey = normalizeSearchText(headingText + '|' + visibleText);
		  if (seen.has(uniqueKey)) return;
		  seen.add(uniqueKey);
		  searchResults.push({el: element, headingText: headingText, text: visibleText.substring(0, 140)});
		});
		searchResults = searchResults.slice(0, 50);
	  };
	  const activateResult = function(item) {
		let parent = item.el.parentElement;
		while (parent) {
		  if (parent.classList.contains('collapse') && !parent.classList.contains('show')
			  && window.bootstrap && bootstrap.Collapse) {
			bootstrap.Collapse.getOrCreateInstance(parent, {toggle: false}).show();
		  }
		  parent = parent.parentElement;
		}
		setTimeout(function() {
		  item.el.scrollIntoView({behavior: 'smooth', block: 'center'});
		  item.el.classList.add('highlight');
		  setTimeout(function() { item.el.classList.remove('highlight'); }, 1500);
		}, 300);
		closeSearchResults();
	  };
	  const updateDropdown = function(keyword) {
		dropdown.replaceChildren();
		activeResultIndex = -1;
		if (!keyword) {
		  closeSearchResults();
		  return;
		}
		if (searchResults.length === 0) {
		  const empty = document.createElement('li');
		  empty.className = 'dropdown-item text-muted disabled';
		  empty.textContent = 'Không tìm thấy nội dung phù hợp';
		  dropdown.appendChild(empty);
		} else {
		  searchResults.forEach(function(item, index) {
			const li = document.createElement('li');
			const button = document.createElement('button');
			button.type = 'button';
			button.className = 'dropdown-item';
			button.id = 'page-search-result-' + index;
			button.setAttribute('role', 'option');
			button.setAttribute('aria-selected', 'false');
			button.textContent = (item.headingText && item.headingText !== item.text ? item.headingText + ' → ' : '') + item.text;
			button.addEventListener('click', function() { activateResult(item); });
			li.appendChild(button);
			dropdown.appendChild(li);
		  });
		}
		dropdown.classList.add('show');
		input.setAttribute('aria-expanded', 'true');
	  };
	  const selectSearchResult = function(index) {
		const options = dropdown.querySelectorAll('[role="option"]');
		if (!options.length) return;
		activeResultIndex = (index + options.length) % options.length;
		options.forEach(function(option, optionIndex) {
		  const selected = optionIndex === activeResultIndex;
		  option.classList.toggle('active', selected);
		  option.setAttribute('aria-selected', selected ? 'true' : 'false');
		});
		const activeOption = options[activeResultIndex];
		input.setAttribute('aria-activedescendant', activeOption.id);
		activeOption.scrollIntoView({block: 'nearest'});
	  };
	  const runSearch = function() {
		const keyword = input.value.trim();
		if (keyword) findElementsWithText(keyword); else searchResults = [];
		updateDropdown(keyword);
	  };
	  const scheduleSearch = function() {
		window.clearTimeout(searchTimer);
		searchTimer = window.setTimeout(runSearch, SEARCH_DEBOUNCE_MS);
	  };

	  input.addEventListener('input', scheduleSearch);
	  input.addEventListener('focus', function() {
		if (input.value.trim() && !dropdown.classList.contains('show')) runSearch();
	  });
	  input.addEventListener('keydown', function(event) {
		if (event.key === 'Escape') {
		  closeSearchResults();
		  input.blur();
		} else if (event.key === 'ArrowDown' && searchResults.length > 0) {
		  event.preventDefault();
		  selectSearchResult(activeResultIndex + 1);
		} else if (event.key === 'ArrowUp' && searchResults.length > 0) {
		  event.preventDefault();
		  selectSearchResult(activeResultIndex - 1);
		} else if (event.key === 'Enter' && searchResults.length > 0) {
		  event.preventDefault();
		  activateResult(searchResults[activeResultIndex >= 0 ? activeResultIndex : 0]);
		}
	  });
	  if (clearButton) {
		clearButton.addEventListener('click', function() {
		  window.clearTimeout(searchTimer);
		  input.value = '';
		  searchResults = [];
		  closeSearchResults();
		  input.focus();
		});
	  }
	  document.addEventListener('click', function(event) {
		if (!searchBar.contains(event.target)) closeSearchResults();
	  });
	  const searchRoot = document.querySelector('main#main') || document.querySelector('main');
	  if (searchRoot && window.MutationObserver) {
		const observer = new MutationObserver(function() {
		  if (input.value.trim() && dropdown.classList.contains('show')) scheduleSearch();
		});
		observer.observe(searchRoot, {childList: true, subtree: true, characterData: true});
	  }
	});
</script>
