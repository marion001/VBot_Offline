function _vbotIsHiddenOutsideAccordion(el) {
    let cur = el;
    while (cur && cur.nodeType === 1) {
        if (cur.tagName === 'FORM') {
            break;
        }
        if (
            !cur.classList.contains('accordion-collapse')
            && !cur.classList.contains('config-section-search-hidden')
            && window.getComputedStyle(cur).display === 'none'
        ) {
            return true;
        }
        cur = cur.parentElement;
    }
    return false;
}

//Kiểm tra và thông báo lỗi nếu Submit có giá trị input trống
function validateFormVBot() {
    const requiredInputs = document.querySelectorAll('input[required], select[required], textarea[required]');
    let firstEmptyInput = null;
    let emptyFields = [];
    requiredInputs.forEach(input => {
        input.classList.remove('empty-field');
        if (input.disabled || _vbotIsHiddenOutsideAccordion(input)) {
            return;
        }
        if (!input.value.trim()) {
            input.classList.add('empty-field');
            if (!firstEmptyInput) {
                firstEmptyInput = input;
            }
            const accordionContent = input.closest('.accordion-collapse');
            if (accordionContent) {
                const accordionId = accordionContent.id;
                const accordion = new bootstrap.Collapse(accordionContent, {
                    show: true
                });
                const accordionHeader = document.querySelector('[data-bs-target="#' + accordionId + '"]');
                const sectionName = accordionHeader ? accordionHeader.textContent.trim() : '';
                let fieldName = input.getAttribute('placeholder') || 
                              input.getAttribute('name') ||
                              input.getAttribute('id') ||
                              'Trường dữ liệu';
                              
                if (sectionName) {
                    fieldName = '<b class="text-success">'+sectionName+'</b> <b class="text-primary">'+fieldName+'</b>';
                }
                emptyFields.push(fieldName);
            } else {
                let fieldName = input.getAttribute('placeholder') || 
                              input.getAttribute('name') ||
                              input.getAttribute('id') ||
                              'Trường dữ liệu';
                const cardHeader = input.closest('.card')?.querySelector('.card-header');
                if (cardHeader) {
                    fieldName = '<b class="text-success">'+cardHeader.textContent.trim()+' </b> <b class="text-primary">'+fieldName+'</b>';
                }
                emptyFields.push(fieldName);
            }
        }
    });
    if (firstEmptyInput) {
        const searchBox = document.getElementById('config-section-search');
        if (searchBox && searchBox.value) {
            searchBox.value = '';
            searchBox.dispatchEvent(new Event('input', { bubbles: true }));
        }
        let anc = firstEmptyInput.parentElement;
        while (anc && anc.nodeType === 1) {
            anc.classList.remove('config-section-search-hidden');
            anc = anc.parentElement;
        }
        const message = '<br/><center class="text-danger"><b>Vui lòng điền đầy đủ thông tin cho các trường giá trị</b></center><hr><b><center>Các Danh Mục Sau Còn Thiếu Tham Số</center></b><br/>- ' + emptyFields.join('<br>- ');
        show_message(message);
        const accordionContent = firstEmptyInput.closest('.accordion-collapse');
        if (accordionContent) {
            new bootstrap.Collapse(accordionContent, {
                show: true
            });
            setTimeout(() => {
                firstEmptyInput.scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
                firstEmptyInput.focus();
            }, 350);
        } else {
            firstEmptyInput.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            setTimeout(() => firstEmptyInput.focus(), 500);
        }
        return false;
    }
    return true;
}

//Ẩn hiển nguồn cài đặt hotword khi được chọn
function selectHotwordWakeup() {
    var selectedValue = document.getElementById("hotword_select_wakeup").value;
    document.getElementById("select_show_picovoice_porcupine").style.display = selectedValue === "porcupine" ? "block" : "none";
    document.getElementById("select_show_snowboy").style.display = selectedValue === "snowboy" ? "block" : "none";
    var mwwEl = document.getElementById("select_show_microwakeword");
    if (mwwEl) {
        mwwEl.style.display = selectedValue === "microwakeword" ? "block" : "none";
    }
}

// Hàm để cuộn lên đầu trang
function scrollToTop(event) {
    event.preventDefault();
    window.scrollTo({
        top: 0,
        behavior: 'smooth'
    });
}

// Hàm để cuộn xuống cuối trang
function scrollToBottom(event) {
    event.preventDefault();
    window.scrollTo({
        top: document.body.scrollHeight,
        behavior: 'smooth'
    });
}

//ẩn hiện Cấu hình STT: khi lựa chọn radio Lựa chọn STT (Speak To Text):
document.querySelectorAll('input[name="stt_select"]').forEach(radio => {
    radio.addEventListener('change', function () {
        const div_select_stt_ggcloud_html = document.getElementById('select_stt_ggcloud_html');
        const div_select_stt_default_html = document.getElementById('select_stt_default_html');
        const div_select_stt_ggcloud_v2_html = document.getElementById('select_stt_ggcloud_v2_html');
        const div_select_stt_dev_html = document.getElementById('select_stt_dev_html');
        if (document.getElementById('stt_ggcloud').checked) {
            div_select_stt_ggcloud_html.style.display = 'block'; // Hiển thị div
        } else {
            div_select_stt_ggcloud_html.style.display = 'none'; // Ẩn div
        }
        if (document.getElementById('stt_default').checked) {
            div_select_stt_default_html.style.display = 'block';
        } else {
            div_select_stt_default_html.style.display = 'none';
        }
        if (document.getElementById('stt_dev').checked) {
            div_select_stt_dev_html.style.display = 'block';
        } else {
            div_select_stt_dev_html.style.display = 'none';
        }
        if (document.getElementById('stt_ggcloud_v2').checked) {
            div_select_stt_ggcloud_v2_html.style.display = 'block';
        } else {
            div_select_stt_ggcloud_v2_html.style.display = 'none';
        }
    });
});

//ẩn hiện cấu hình tts khi được lựa chọn
document.querySelectorAll('input[name="tts_select"]').forEach(radio => {
    radio.addEventListener('change', function () {
        const div_select_tts_ggcloud_html = document.getElementById('select_tts_ggcloud_html');
        const div_select_tts_default_html = document.getElementById('select_tts_default_html');
        const div_select_tts_edge_html = document.getElementById('select_tts_edge_html');
        const div_select_tts_edge_ssml_html = document.getElementById('select_tts_edge_ssml_html');
        const div_select_tts_ggtranslate_html = document.getElementById('select_tts_ggtranslate_html');
        const div_select_tts_ggcloud_key = document.getElementById('select_tts_ggcloud_key');
        const div_select_tts_zalo_html = document.getElementById('select_tts_zalo_html');
        const div_select_tts_viettel_html = document.getElementById('select_tts_viettel_html');
        if (document.getElementById('tts_ggcloud').checked) {
            load_list_GoogleVoices_tts('tts_ggcloud');
            div_select_tts_ggcloud_html.style.display = 'block'; // Hiển thị div
        } else {
            div_select_tts_ggcloud_html.style.display = 'none'; // Ẩn div
        }
        if (document.getElementById('tts_default').checked) {
            div_select_tts_default_html.style.display = 'block';
            document.getElementById("tts_dev_customize_active").checked = false;
        } else {
            div_select_tts_default_html.style.display = 'none';
        }
        if (document.getElementById('tts_zalo').checked) {
            getBacklistData('backlist->tts_zalo', 'tts_zalo_backlist_content');
            div_select_tts_zalo_html.style.display = 'block';
            document.getElementById("tts_dev_customize_active").checked = false;
        } else {
            div_select_tts_zalo_html.style.display = 'none';
        }
        if (document.getElementById('tts_viettel').checked) {
            getBacklistData('backlist->tts_viettel', 'tts_viettel_backlist_content');
            div_select_tts_viettel_html.style.display = 'block';
            document.getElementById("tts_dev_customize_active").checked = false;
        } else {
            div_select_tts_viettel_html.style.display = 'none';
        }
        if (document.getElementById('tts_edge').checked) {
            if (typeof load_list_EdgeVoices_tts === 'function') {
                load_list_EdgeVoices_tts('tts_edge', false);
            }
            div_select_tts_edge_html.style.display = 'block';
            document.getElementById("tts_dev_customize_active").checked = false;
        } else {
            div_select_tts_edge_html.style.display = 'none';
        }
        if (div_select_tts_edge_ssml_html) {
            if (document.getElementById('tts_edge_ssml') && document.getElementById('tts_edge_ssml').checked) {
                if (typeof load_list_EdgeVoices_tts === 'function') {
                    load_list_EdgeVoices_tts('tts_edge_ssml', false);
                }
                div_select_tts_edge_ssml_html.style.display = 'block';
                document.getElementById("tts_dev_customize_active").checked = false;
            } else {
                div_select_tts_edge_ssml_html.style.display = 'none';
            }
        }
        if (div_select_tts_ggtranslate_html) {
            if (document.getElementById('tts_ggtranslate') && document.getElementById('tts_ggtranslate').checked) {
                div_select_tts_ggtranslate_html.style.display = 'block';
                document.getElementById("tts_dev_customize_active").checked = false;
            } else {
                div_select_tts_ggtranslate_html.style.display = 'none';
            }
        }
        if (document.getElementById('tts_ggcloud_key').checked) {
            load_list_GoogleVoices_tts('tts_ggcloud_key');
            div_select_tts_ggcloud_key.style.display = 'block';
            document.getElementById("tts_dev_customize_active").checked = false;
        } else {
            div_select_tts_ggcloud_key.style.display = 'none';
        }
        if (document.getElementById('tts_dev_customize').checked) {
            document.getElementById("tts_dev_customize_active").checked = true;
        }
    });
});

//Hiển thị list hotword Snowboy
function displayResults_Hotword_Snowboy(data) {
    const resultsDiv_snowboy = document.getElementById('results_body_hotword_snowboy');
    const resultsDiv_snowboy1 = document.getElementById('results_body_hotword_snowboy1');
    if (!resultsDiv_snowboy || !resultsDiv_snowboy1) {
        console.error('Không tìm thấy phần tử HTML cần thiết.');
        return;
    }
    resultsDiv_snowboy.innerHTML = '';
    resultsDiv_snowboy1.innerHTML = '';
    let selectHtml = '';
    if (Array.isArray(data.config) && data.config.length > 0) {
        let tableContent = '';
        data.config.forEach(function (item, index) {
            const safeFileName = vbotEscapeHtml(item.file_name || '');
            const filePath = String(data.path_hotword || '') + String(item.file_name || '');
            tableContent +=
                '<tr>' +
                '<td style="text-align: center; vertical-align: middle;">' + (index + 1) + '</td>' +
                '<td style="text-align: center; vertical-align: middle;">' +
                '<div class="form-switch">' +
                '<input class="form-check-input" type="checkbox" name="snowboy_active_' + index + '" ' + (item.active ? 'checked' : '') + '>' +
                '</div>' +
                '</td>' +
                '<td>' +
                '<input readonly class="form-control" type="text" name="snowboy_file_name_' + index + '" value="' + safeFileName + '">' +
                '</td>' +
                '<td>' +
                '<input class="form-control" type="number" name="snowboy_sensitive_' + index + '" value="' + item.sensitive + '" step="0.1" min="0.1" max="1.0">' +
                '</td>' +
                '<td style="text-align: center; vertical-align: middle;">' +
                '<center>' +
                '<button type="button" class="btn btn-danger" title="Xóa file: ' + safeFileName + '" onclick="' + vbotInlineHandler('deleteFile', [filePath, data.lang]) + '">' +
                '<i class="bi bi-trash"></i>' +
                '</button> ' +
                '<button type="button" class="btn btn-success" title="Tải xuống file: ' + safeFileName + '" onclick="' + vbotInlineHandler('downloadFile', [filePath]) + '">' +
                '<i class="bi bi-download"></i>' +
                '</button>' +
                '</center>' +
                '</td>' +
                '</tr>';
        });
        tableContent +=
            '<tr>' +
            '<td colspan="5" style="text-align: center;">' +
            '<label for="upload_files_hotword_snowboy"><font color=blue>Tải lên file hotword <b>.umdl</b> hoặc <b>.pmdl</b></font></label>' +
            '<div class="input-group">' +
            '<input class="form-control" type="file" name="upload_files_hotword_snowboy[]" id="upload_files_hotword_snowboy" accept=".pmdl,.umdl" multiple>' +
            ' <button class="btn btn-primary"  type="button" onclick="uploadFilesHotwordSnowboy()">Tải Lên</button>' +
            '</div>' +
            '<br/><button type="submit" name="save_hotword_snowboy" class="btn btn-success rounded-pill" title="Lưu cài đặt hotword">Lưu Cài Đặt Hotword</button>' +
            '</td>' +
            '</tr>';
        resultsDiv_snowboy1.innerHTML =
            selectHtml +
            '<tr>' +
            '<th><center>STT</center></th>' +
            '<th><center>Kích Hoạt</center></th>' +
            '<th><center>File Hotword</center></th>' +
            '<th><center>Độ Nhạy</center></th>' +
            '<th><center>Hành Động</center></th>' +
            '</tr>';
        resultsDiv_snowboy.innerHTML = tableContent;
    } else {
        resultsDiv_snowboy.innerHTML = '<tr><td colspan="5"><center>Không có dữ liệu hotword nào.</center></td></tr>';
    }
}

//Giải thích thông số Ngưỡng (Cutoff) và Cửa Sổ Trượt của microWakeWord
function showMicroWakeWordHelp(topic) {
    if (topic === 'cutoff') {
        show_message(
            '<center><b class="text-primary">Ngưỡng (Cutoff / probability_cutoff)</b></center><hr/>' +
            '<p><b>Tác dụng:</b> Mức điểm xác suất tối thiểu (từ <code>0.05</code> đến <code>0.99</code>) mà giá trị trung bình của <b>Cửa Sổ Trượt</b> phải vượt qua để VBot xác nhận bạn vừa gọi đúng từ đánh thức.</p>' +
            '<ul>' +
            '<li><b>Tăng ngưỡng</b> (vd <code>0.90 → 0.97</code>): Chặt hơn, giảm kích hoạt nhầm khi có TV hoặc tiếng nói chuyện nền, nhưng gọi nhỏ hoặc ở xa có thể khó nhận hơn.</li>' +
            '<li><b>Giảm ngưỡng</b> (vd <code>0.97 → 0.85</code>): Nhạy hơn, gọi nhẹ/xa dễ ăn hơn, nhưng dễ kích hoạt nhầm trong môi trường ồn.</li>' +
            '</ul>' +
            '<p><b>Mẹo chỉnh nhanh:</b> Gọi khó ăn thì hạ từng nấc <code>0.02</code>; hay tự bật nhầm thì tăng từng nấc <code>0.01 – 0.02</code>.</p>'
        );
        return;
    }
    if (topic === 'window') {
        show_message(
            '<center><b class="text-primary">Cửa Sổ Trượt (Sliding Window)</b></center><hr/>' +
            '<p><b>Tác dụng:</b> Số khung dự đoán liên tiếp gần nhất (mỗi khung ~<code>30 ms</code>) được lấy <b>trung bình cộng</b> để làm mượt tín hiệu trước khi so với <b>Ngưỡng (Cutoff)</b>. Ví dụ giá trị <code>6</code> nghĩa là lấy trung bình trong khoảng <code>180 ms</code>.</p>' +
            '<ul>' +
            '<li><b>Tăng cửa sổ trượt</b> (vd <code>5 → 7</code>): Lọc tốt các tiếng động ngắn đột ngột (ho, gõ bàn, âm tiết lướt qua trên TV), giảm nhận nhầm, nhưng phản hồi trễ hơn vài chục ms. Nếu đặt quá lớn với từ khóa ngắn sẽ làm giảm độ nhạy.</li>' +
            '<li><b>Giảm cửa sổ trượt</b> (vd <code>6 → 4</code>): Bắt nhanh và nhạy hơn cho từ khóa ngắn, nhưng dễ dính nhận nhầm bởi tiếng động thoáng qua.</li>' +
            '</ul>' +
            '<p><b>Gợi ý:</b> Từ khóa ngắn 2 âm tiết nên để <code>5 – 7</code>; từ dài 3–4 âm tiết có thể để <code>5 – 8</code>.</p>'
        );
    }
}

//Hiển thị list hotword microWakeWord
function displayResults_Hotword_MicroWakeWord(data) {
    const resultsDiv = document.getElementById('results_body_hotword_microwakeword');
    const resultsHead = document.getElementById('results_body_hotword_microwakeword1');
    if (!resultsDiv || !resultsHead) {
        console.error('Không tìm thấy phần tử HTML microWakeWord cần thiết.');
        return;
    }
    resultsDiv.innerHTML = '';
    resultsHead.innerHTML = '';
    let tableContent = '';
    const hasModels = Array.isArray(data.config) && data.config.length > 0;
    if (hasModels) {
        data.config.forEach(function (item, index) {
            const safeFileName = vbotEscapeHtml(item.file_name || '');
            const filePath = String(data.path_hotword || '') + String(item.file_name || '');
            const rawCutoff = Number(item.probability_cutoff);
            const cutoff = Number.isFinite(rawCutoff) ? rawCutoff : 0.85;
            const rawWin = parseInt(item.sliding_window_size, 10);
            const winSize = Number.isFinite(rawWin) ? rawWin : 5;
            tableContent +=
                '<tr>' +
                '<td style="text-align: center; vertical-align: middle;">' + (index + 1) + '</td>' +
                '<td style="text-align: center; vertical-align: middle;">' +
                '<div class="form-switch">' +
                '<input class="form-check-input" type="checkbox" name="mww_active_' + index + '" ' + (item.active ? 'checked' : '') + '>' +
                '</div>' +
                '</td>' +
                '<td>' +
                '<input readonly class="form-control" type="text" name="mww_file_name_' + index + '" value="' + safeFileName + '">' +
                '</td>' +
                '<td>' +
                '<input class="form-control" type="number" name="mww_cutoff_' + index + '" value="' + cutoff + '" step="0.01" min="0.05" max="0.999">' +
                '</td>' +
                '<td>' +
                '<input class="form-control" type="number" name="mww_window_' + index + '" value="' + winSize + '" step="1" min="1" max="30">' +
                '</td>' +
                '<td style="text-align: center; vertical-align: middle;">' +
                '<center>' +
                '<button type="button" class="btn btn-danger" title="Xóa model: ' + safeFileName + '" onclick="' + vbotInlineHandler('deleteFile', [filePath, 'microwakeword']) + '">' +
                '<i class="bi bi-trash"></i>' +
                '</button> ' +
                '<button type="button" class="btn btn-success" title="Tải xuống file: ' + safeFileName + '" onclick="' + vbotInlineHandler('downloadFile', [filePath]) + '">' +
                '<i class="bi bi-download"></i>' +
                '</button>' +
                '</center>' +
                '</td>' +
                '</tr>';
        });
    } else {
        tableContent += '<tr><td colspan="6" style="text-align: center;">Chưa có model microWakeWord nào. Hãy nhấn <b>Scan Và Ghi Mới</b> hoặc tải lên file <code>.tflite</code>.</td></tr>';
    }
    tableContent +=
        '<tr>' +
        '<td colspan="6" style="text-align: center;">' +
        (hasModels ? '<input type="hidden" name="mww_table_present" value="1">' : '') +
        '<label for="upload_files_hotword_microwakeword"><font color=blue>Tải lên file model microWakeWord <b>.tflite</b></font></label>' +
        '<div class="input-group">' +
        '<input class="form-control" type="file" name="upload_files_hotword_microwakeword[]" id="upload_files_hotword_microwakeword" accept=".tflite" multiple>' +
        ' <button class="btn btn-primary" type="button" onclick="uploadFilesHotwordMicroWakeWord()">Tải Lên</button>' +
        '</div>' +
        (hasModels ? '<br/><button type="submit" name="save_hotword_microwakeword" class="btn btn-success rounded-pill" title="Lưu cài đặt microWakeWord">Lưu Cài Đặt microWakeWord</button>' : '') +
        '</td>' +
        '</tr>';
    resultsHead.innerHTML =
        '<tr>' +
        '<th><center>STT</center></th>' +
        '<th><center>Kích Hoạt</center></th>' +
        '<th><center>File Model (.tflite)</center></th>' +
        '<th><center>Ngưỡng (Cutoff) <i class="bi bi-question-circle-fill" role="button" tabindex="0" style="cursor:pointer;" title="Xem giải thích Ngưỡng (Cutoff)" onclick="showMicroWakeWordHelp(\'cutoff\')" onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();showMicroWakeWordHelp(\'cutoff\');}"></i></center></th>' +
        '<th><center>Cửa Sổ Trượt <i class="bi bi-question-circle-fill" role="button" tabindex="0" style="cursor:pointer;" title="Xem giải thích Cửa Sổ Trượt" onclick="showMicroWakeWordHelp(\'window\')" onkeydown="if(event.key===\'Enter\'||event.key===\' \'){event.preventDefault();showMicroWakeWordHelp(\'window\');}"></i></center></th>' +
        '<th><center>Hành Động</center></th>' +
        '</tr>';
    resultsDiv.innerHTML = tableContent;
}

//Hiển thị list hotword Picovoice/Procupine
function displayResults_Hotword_dataa(data) {
    const resultsDiv = document.getElementById('results_body_hotword');
    const resultsDiv1 = document.getElementById('results_body_hotword1');
    resultsDiv.innerHTML = '';
    resultsDiv1.innerHTML = '';
    let reponse_lang = data.lang === "vi" ? "Tiếng Việt" : "Tiếng Anh";
    const langDiv = document.getElementById('language_hotwordd');
    langDiv.innerHTML = '<strong>- Ngôn ngữ: </strong> <font color="red" id="data_lang_shows" value="' + vbotEscapeHtml(data.lang || '') + '">' + vbotEscapeHtml(reponse_lang) + '</font><br/>- File Thư Viện Đang Dùng: <font color="red">' + vbotEscapeHtml(data.config_lib_pv_to_lang || '') + '</font>';
    const fileList = data.files_lib_pv;
    var selectHtml = '<tr><td colspan="4"><div class="form-floating mb-3"><select required class="form-select" id="select_file_lib_pv" name="select_file_lib_pv">';
    selectHtml += '<option value="">Hãy chọn file thư viện .pv ' + reponse_lang + ' để cấu hình</option>';
    fileList.forEach(function (file) {
        var isSelected_lib = (file === data.config_lib_pv_to_lang) ? ' selected' : '';
        selectHtml += '<option value="' + vbotEscapeHtml(file) + '"' + isSelected_lib + '>' + vbotEscapeHtml(file) + '</option>';
    });
    selectHtml += '</select><div class="invalid-feedback">Hãy chọn file thư viện .pv ' + reponse_lang + ' để cấu hình</div> <label for="select_file_lib_pv">Chọn file thư viện Hotword: ' + reponse_lang + '</label></div></td>';
    selectHtml += '<td style="text-align: center; vertical-align: middle;"><center><button type="button" class="btn btn-danger" id="deleteFilePV" title="Xóa file: "><i class="bi bi-trash"></i></button>  <button type="button" class="btn btn-success" id="downloadFilePV" title="Tải xuống file: "><i class="bi bi-download"></i></button> </center></td></tr>';
    if (Array.isArray(data.config) && data.config.length > 0) {
        let i_up = 0;
        let tableContent = '';
        data.config.forEach((item, index) => {
            i_up++;
            const safeFileName = vbotEscapeHtml(item.file_name || '');
            const filePath = String(data.path_ppn || '') + String(item.file_name || '');
            tableContent +=
                '<tr>' +
                '<td style="text-align: center; vertical-align: middle;">' + i_up + '</td>' +
                '<td style="text-align: center; vertical-align: middle;"><div  class="form-switch"><input class="form-check-input" type="checkbox" name="active_' + index + '" ' + (item.active ? 'checked' : '') + '></div></td>' +
                '<td><input readonly class="form-control" type="text" name="file_name_' + index + '" value="' + safeFileName + '"></td>' +
                '<td><input class="form-control" type="number" name="sensitive_' + index + '" value="' + item.sensitive + '" step="0.1" min="0.1" max="1.0"></td>' +
                '<td style="text-align: center; vertical-align: middle;"><center><button type="button" class="btn btn-danger" title="Xóa file: ' + safeFileName + '" onclick="' + vbotInlineHandler('deleteFile', [filePath, data.lang]) + '"><i class="bi bi-trash"></i></button> ' +
                '  <button type="button" class="btn btn-success" title="Tải xuống file: ' + safeFileName + '" onclick="' + vbotInlineHandler('downloadFile', [filePath]) + '"><i class="bi bi-download"></i></button></center></td>' +
                '</tr>';
        });
        tableContent +=
            '<tr>' +
            '<td colspan="5" style="text-align: center;">' +
            '<input type="hidden" name="lang_hotword_get" id="lang_hotword_get" value="' + data.lang + '">' +
            '<label for="upload_files_ppn_pv"><font color=blue>Tải lên file hotword .ppn hoặc file thư viện .pv cho <b>' + reponse_lang + '</b></font></label>' +
            '<div class="input-group">' +
            '<input class="form-control" type="file" name="upload_files_ppn_pv[]" id="upload_files_ppn_pv" accept=".ppn,.pv" multiple>' +
            ' <button class="btn btn-primary"  type="button" onclick="uploadFilesHotwordPPNandPV()">Tải Lên</button>' +
            '</div>' +
            '<br/><button type="submit" name="save_hotword_theo_lang" class="btn btn-success rounded-pill" title="Lưu cài đặt hotword">Lưu Cài Đặt Hotword</button>' +
            '</td>' +
            '</tr>';
        resultsDiv1.innerHTML +=
            selectHtml +
            '<tr><th><center>STT</center></th>' +
            '<th><center>Kích Hoạt</center></th>' +
            '<th><center>File Hotword</center></th>' +
            '<th><center>Độ Nhạy</center></th>' +
            '<th><center>Hành Động</center></th></tr>';
        resultsDiv.innerHTML = tableContent;
    }
    //Nếu không có dữ liệu hotword trong COnfig.json là rỗng: []
    else {
        let i_up = 0;
        let tableContent = '';
        var selectHtml = '<tr><td colspan="4"><div class="form-floating mb-3"><select required class="form-select" id="select_file_lib_pv" name="select_file_lib_pv">';
        selectHtml += '<option value="">Hãy chọn file thư viện .pv ' + reponse_lang + ' để cấu hình</option>';
        fileList.forEach(function (file) {
            var isSelected_lib = (file === data.config_lib_pv_to_lang) ? ' selected' : '';
            selectHtml += '<option value="' + file + '"' + isSelected_lib + '>' + file + '</option>';
        });
        selectHtml += '</select><div class="invalid-feedback">Hãy chọn file thư viện .pv ' + reponse_lang + ' để cấu hình</div> <label for="select_file_lib_pv">Chọn file thư viện Hotword: ' + reponse_lang + '</label></div></td>';
        selectHtml += '<td style="text-align: center; vertical-align: middle;"><center><button type="button" class="btn btn-danger" id="deleteFilePV" title="Xóa file: "><i class="bi bi-trash"></i></button>  <button type="button" class="btn btn-success" id="downloadFilePV" title="Tải xuống file: "><i class="bi bi-download"></i></button> </center></td></tr>';
        resultsDiv1.innerHTML = selectHtml;
        tableContent += '<tr><td colspan="5" class="text-danger"><center>Không có dữ liệu Hotword nào được cấu hình với ngôn ngữ ' + reponse_lang + '</center></td></tr>';
        tableContent +=
            '<tr>' +
            '<td colspan="5" style="text-align: center;">' +
            '<input type="hidden" name="lang_hotword_get" id="lang_hotword_get" value="' + data.lang + '">' +
            '<label for="upload_files"><font color=blue>Tải lên file hotword .ppn hoặc file thư viện .pv cho <b>' + reponse_lang + '</b></font></label>' +
            '<div class="input-group">' +
            '<input class="form-control" type="file" name="upload_files_ppn_pv[]" id="upload_files_ppn_pv" accept=".ppn,.pv" multiple>' +
            ' <button class="btn btn-primary"  type="button" onclick="uploadFilesHotwordPPNandPV()">Tải Lên</button>' +
            '</div>' +
            '<br/><button type="submit" name="save_hotword_theo_lang" class="btn btn-success rounded-pill" title="Lưu cài đặt hotword">Lưu Cài Đặt Hotword</button>' +
            '</td>' +
            '</tr>';
        resultsDiv.innerHTML = tableContent;
    }
    var selectedValuee = document.getElementById('select_file_lib_pv').value;
    var deleteIconn = document.getElementById('deleteFilePV');
    var downloadIcon = document.getElementById('downloadFilePV');
    deleteIconn.onclick = function () {
        if (selectedValuee) {
            deleteFile(data.path_pv + selectedValuee);
            loadConfigHotword(data.lang);
        } else {
            show_message('Cần chọn file thư viện .pv trước khi xóa');
        }
    };
    //Thiết lập onclick tải xuống file
    downloadIcon.onclick = function () {
        if (selectedValuee) {
            downloadFile(data.path_pv + selectedValuee);
        } else {
            show_message('Cần chọn file thư viện .pv trước khi tải xuống');
        }
    };
    //Lắng nghe sự kiện thay đổi trên thẻ select pv để xóa file
    document.getElementById('select_file_lib_pv').addEventListener('change', function () {
        var selectedValue = this.value;
        var deleteIcon = document.getElementById('deleteFilePV');
        var downloadIcon = document.getElementById('downloadFilePV');
        deleteIcon.onclick = function () {
            if (selectedValue) {
                deleteFile(data.path_pv + selectedValue);
                loadConfigHotword(data.lang);
            } else {
                show_message('Cần chọn file thư viện .pv trước khi xóa');
            }
        };
        downloadIcon.onclick = function () {
            if (selectedValue) {
                downloadFile(data.path_pv + selectedValue);
            } else {
                show_message('Cần chọn file thư viện .pv trước khi tải xuống');
            }
        };
        deleteIcon.title = 'Xóa file: ' + selectedValue;
        downloadIcon.title = 'Tải xuống file: ' + selectedValue;
    });
}

//Xóa thẻ input đài báo radio
function delete_Dai_bao_Radio(index_id, name_dai_radio) {
    if (name_dai_radio !== null) {
        if (!confirm('Bạn có chắc chắn muốn xóa đài "' + name_dai_radio + '" này không?')) {
            return;
        }
    }
    var row = document.getElementById('radio-row-' + index_id);
    if (row) {
        row.remove();
    }
}

//Xóa thẻ input báo, tin tức
function delete_NewsPaper(index_id, name_newspaper) {
    if (name_newspaper !== null) {
        if (!confirm('Bạn có chắc chắn muốn xóa kênh báo: "' + name_newspaper + '" này không?')) {
            return;
        }
    }
    var row = document.getElementById('newspaper-row-' + index_id);
    if (row) {
        row.remove();
    }
}

//Kiểm tra key dify
function test_key_difyAI() {
    loading('show');
    var dify_ai_key = document.getElementById('dify_ai_key').value;
    const url = 'https://api.dify.ai/v1/chat-messages';
    const headers = {
        'Authorization': 'Bearer ' + dify_ai_key,
        'Content-Type': 'application/json',
    };
    const data = {
        "inputs": {},
        "query": "Chào bạn",
        "response_mode": "blocking",
        "user": "VBot_Assistant_TestKey",
    };
    const xhr = vbotCreateXhr();
    xhr.open('POST', url, true);
    Object.keys(headers).forEach(key => {
        xhr.setRequestHeader(key, headers[key]);
    });
    xhr.onload = function () {
        try {
            if (xhr.status === 200) {
                try {
                    const responseData = JSON.parse(xhr.responseText);
                    const answerDifyAI = responseData.answer || null;
                    if (answerDifyAI) {
                        loading('hide');
                        show_message("<font color='green'><center>Kiểm tra thành công</center></font><br/>-Dữ liệu trả về: " + answerDifyAI);
                    } else {
                        loading('hide');
                        show_message("Không có dữ liệu phản hồi từ Dify AI");
                    }
                } catch (e) {
                    loading('hide');
                    show_message("[Dify AI] Lỗi phân tích dữ liệu JSON: " + e);
                }
            } else {
                loading('hide');
                show_message("[Dify AI] Lỗi HTTP (" + xhr.status + "): " + xhr.statusText);
            }
        } catch (e) {
            loading('hide');
            show_message("[Dify AI] Lỗi xử lý phản hồi: " + e);
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message("[Dify AI] Lỗi kết nối HTTP, vui lòng kiểm tra lại kết nối mạng.");
    };
    try {
        xhr.send(JSON.stringify(data));
    } catch (e) {
        loading('hide');
        show_message("[Dify AI] Lỗi gửi yêu cầu HTTP: " + e);
    }
}

//Test key ChatGPT
function test_key_ChatGPT(text) {
    loading("show");
    var apiKey = document.getElementById('chat_gpt_key').value;
    var url_API = document.getElementById('chat_gpt_url_api').value;
    //const url_API = "https://api.openai.com/v1/chat/completions";
    const xhr = vbotCreateXhr();
    xhr.open("POST", url_API, true);
    xhr.setRequestHeader("Content-Type", "application/json");
    xhr.setRequestHeader("Authorization", 'Bearer ' + apiKey);
    const body = JSON.stringify({
        model: "gpt-3.5-turbo",
        messages: [{
            role: "system",
            content: "Bạn là một trợ lý thông minh"
        }, {
            role: "user",
            content: text
        }]
    });
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                loading("hide");
                const response = JSON.parse(xhr.responseText);
                const reply = response.choices[0].message.content;
                show_message('<center>Kiểm Tra API KEY Thành Công</center><br/>Phản hồi: <font color=green>' + reply + '</font>');
            } else {
                loading("hide");
                show_message('Lỗi xảy ra:<br/><font color=red>' + xhr.responseText + '</font>');
            }
        }
    };
    xhr.send(body);
}

//Test, kiểm tra toàn bộ danh sách Key Gemini
function test_key_Gemini(text) {
    loading("show");
    var rawGeminiKeys = (document.getElementById('google_gemini_key') || {}).value || '';
    var seenKeys = {};
    var apiKeys = [];
    rawGeminiKeys.split(/\r?\n/).forEach(function (s) {
        var k = s.trim();
        if (k && !seenKeys[k]) {
            seenKeys[k] = true;
            apiKeys.push(k);
        }
    });
    var gemini_models_name = ((document.getElementById('gemini_models_name') || {}).value || '').trim();
    var apiVersion = ((document.getElementById('gemini_api_version') || {}).value || '').trim();
    if (!apiKeys.length || !gemini_models_name || !apiVersion) {
        loading("hide");
        show_message('<b class="text-danger">Thiếu tham số cấu hình để kiểm tra Gemini: API Key, Model name hoặc API version</b>');
        return;
    }

    function escapeHtmlGem(str) {
        return String(str || '').replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function maskKeyGem(k) {
        if (k.length <= 12) return k;
        return k.slice(0, 8) + '...' + k.slice(-4);
    }

    var payloadStr = JSON.stringify({
        contents: [{
            parts: [{
                text: text || 'xin chào'
            }]
        }]
    });

    function checkSingleKey(apiKey, idx) {
        return new Promise(function (resolve) {
            var url = 'https://generativelanguage.googleapis.com/' + encodeURIComponent(apiVersion)
                + '/models/' + encodeURIComponent(gemini_models_name)
                + ':generateContent?key=' + encodeURIComponent(apiKey);
            var xhr = vbotCreateXhr();
            xhr.open('POST', url, true);
            xhr.setRequestHeader('Content-Type', 'application/json');
            xhr.timeout = 15000;
            xhr.onreadystatechange = function () {
                if (xhr.readyState === XMLHttpRequest.DONE) {
                    var parsed = null;
                    try { parsed = JSON.parse(xhr.responseText || '{}'); } catch (e) { parsed = null; }
                    if (xhr.status === 200 && parsed && parsed.candidates && parsed.candidates.length > 0) {
                        var parts = (parsed.candidates[0].content && parsed.candidates[0].content.parts) || [];
                        var reply = parts.map(function (p) { return p.text || ''; }).join(' ').trim();
                        resolve({
                            index: idx + 1,
                            key: apiKey,
                            ok: true,
                            status: 200,
                            detail: reply.slice(0, 140) || 'OK'
                        });
                    } else {
                        var errMsg = (parsed && parsed.error && parsed.error.message)
                            ? parsed.error.message
                            : ('HTTP ' + (xhr.status || 'Network Error'));
                        resolve({
                            index: idx + 1,
                            key: apiKey,
                            ok: false,
                            status: xhr.status || 0,
                            detail: errMsg
                        });
                    }
                }
            };
            xhr.ontimeout = function () {
                resolve({ index: idx + 1, key: apiKey, ok: false, status: 0, detail: 'Hết thời gian chờ (Timeout 15s)' });
            };
            xhr.onerror = function () {
                resolve({ index: idx + 1, key: apiKey, ok: false, status: 0, detail: 'Lỗi kết nối mạng tới Google API' });
            };
            xhr.send(payloadStr);
        });
    }

    Promise.all(apiKeys.map(checkSingleKey)).then(function (results) {
        loading("hide");
        var okCount = results.filter(function (r) { return r.ok; }).length;
        var summaryCls = okCount === results.length ? 'text-success' : (okCount > 0 ? 'text-warning' : 'text-danger');
        var html = '<div class="text-center mb-2"><b class="' + summaryCls + '">Kết Quả Kiểm Tra Gemini API Keys: '
            + okCount + ' / ' + results.length + ' Key Hoạt Động</b></div>'
            + '<div class="small text-muted text-center mb-2">Mô hình: <b>' + escapeHtmlGem(gemini_models_name)
            + '</b> • Phiên bản API: <b>' + escapeHtmlGem(apiVersion) + '</b></div>'
            + '<div style="max-height:360px;overflow-y:auto;text-align:left;">';
        results.forEach(function (r) {
            var badge = r.ok
                ? '<span class="badge bg-success">OK</span>'
                : '<span class="badge bg-danger">Lỗi ' + (r.status ? '(' + r.status + ')' : '') + '</span>';
            var detailCls = r.ok ? 'text-success' : 'text-danger';
            html += '<div class="border rounded p-2 mb-2 small">'
                + '<div><b>Key #' + r.index + ':</b> <code>' + escapeHtmlGem(maskKeyGem(r.key)) + '</code> ' + badge + '</div>'
                + '<div class="' + detailCls + ' mt-1" style="word-break:break-word;">' + escapeHtmlGem(r.detail) + '</div>'
                + '</div>';
        });
        html += '</div>';
        show_message(html);
    });
}

//tách lấy tên file và đuôi từ đường dẫn path
function getFileNameFromPath(filePath) {
    var parts = filePath.split('/');
    var fileNameWithExtension = parts.pop();
    return fileNameWithExtension;
}

//Chọn Mic để đẩy vào value của thẻ input Mic
function selectDevice_MIC(id) {
    var micInput = document.getElementById('mic_id');
    if (micInput) {
        micInput.value = id;
        showMessagePHP('Đã chọn Mic có id là: ' + id, 5);
    } else {
        show_message('Không tìm thấy thẻ input với id "mic_id".', 5);
    }
}

//Chọn Speaker để đẩy vào value của thẻ Tên thiết bị (alsamixer):
function selectDevice_Alsamixer(name) {
    const hubPCM = {
        ...(window.vbotUsbMixers || {}),
        VBot_One_Hub_Microphone: ['alsa_capture', 'vbot_hub_microphone'],
        VBot_One_Hub_Speaker: ['alsa_playback', 'vbot_hub_speaker']
    };
    if (Object.prototype.hasOwnProperty.call(hubPCM, name)) {
        const [id, pcm] = hubPCM[name];
        const select = document.getElementById(id);
        if (!select) {
            show_message('WebUI chưa hỗ trợ chọn đường âm thanh này trong /etc/asound.conf. Kiểm tra cấu hình ALSA của hệ thống.', 7);
            return;
        }
        if (!Array.from(select.options).some(option => option.value === pcm && !option.disabled)) {
            show_message('Không tìm thấy ' + pcm + ' trong danh sách ALSA. Kiểm tra thiết bị âm thanh USB rồi tải lại trang.', 5);
            return;
        }
        select.value = pcm;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        showMessagePHP('Đã chọn ' + name + '. Lưu và khởi động lại VBot để áp dụng.', 5);
        return;
    }
    if (name === 'VBot_DAC_Microphone') {
        show_message('Để đổi mic, chọn Thiết bị thu âm (mic). Mục này chỉ điều chỉnh mic DAC.', 5);
        return;
    }
    const playback = document.getElementById('alsa_playback');
    if (playback && playback.value.startsWith('vbot_')) {
        playback.value = '';
        playback.dispatchEvent(new Event('change', { bubbles: true }));
    }
    var alsamixerInput = document.getElementById('alsamixer_name');
    if (alsamixerInput) {
        alsamixerInput.value = name;
        showMessagePHP('Đã chọn thiết bị trong alsamixer có tên là: ' + name, 3);
    } else {
        show_message('Không tìm thấy thẻ input với id "alsamixer_name".', 3);
    }
}

//Play nghe thử âm thanh tts mẫu của google CLOUD
function play_tts_sample_gcloud(id_html) {
    loading('show');
    const selectElement = document.getElementById(id_html);
    if (selectElement) {
        if (selectElement.value) {
            playAudio('https://cloud.google.com/static/text-to-speech/docs/audio/' + selectElement.value + '.wav');
            loading('hide');
        } else {
            loading('hide');
            show_message('Cần chọn 1 giọng đọc để nghe thử');
        }
    } else {
        loading('hide');
        showMessagePHP('Không tìm thấy dữ liệu thẻ select với id:' + id_html, 3);
    }

}

//Cập nhật bảng mã màu vào thẻ input
//Thiết lập giá trị ban đầu cho các thẻ input khi DOM sẵn sàng (không phải chờ toàn bộ tài nguyên trang)
document.addEventListener('DOMContentLoaded', function () {
    setColorPickerValue('color_led_think', 'led_think');
    setColorPickerValue('color_led_mutex', 'led_mute');
});

//Hàm thiết lập màu cho các thẻ colorPicker dựa trên giá trị colorCodeInput
function setColorPickerValue(colorPickerId, colorCodeInputId) {
    const colorInputEl = document.getElementById(colorCodeInputId);
    const colorPickerEl = document.getElementById(colorPickerId);
    if (!colorInputEl || !colorPickerEl) return;
    colorPickerEl.value = '#' + colorInputEl.value;
}

//Hàm cập nhật mã màu vào thẻ input
function updateColorCode_input(colorPickerId, colorCodeInputId) {
    const selectedColor = document.getElementById(colorPickerId).value.substring(1);
    document.getElementById(colorCodeInputId).value = selectedColor;
}

//Kiểm tra đăng nhập
function check_info_login_olli() {
    loading('show');
    var rawUsername = document.getElementById("olli_assistant_username").value.trim();
    var password = document.getElementById("olli_assistant_password").value;
    var isEmail = /^[^@]+@[^@]+\.[^@]+$/.test(rawUsername);
    var username = rawUsername;
    if (!isEmail) {
        if (/^\+84\d{9}$/.test(username)) {
        } else if (/^0\d{9}$/.test(username)) {
            username = '+84' + username.substring(1);
        } else if (/^\d{9}$/.test(username)) {
            username = '+84' + username;
        } else {
            show_message("Tài khoản đăng nhập không hợp lệ");
            loading('hide');
            return;
        }
    }
    var url = isEmail ? atob('aHR0cHM6Ly91c2Vycy5pdmlldC5jb20vdjEvYXV0aC9sb2dpbg==') : atob('aHR0cHM6Ly91c2Vycy5pdmlldC5jb20vdjEvYXV0aC9vdHAvbG9naW4=');
    var data = isEmail ? { email: username, password: password } : { phone_number: username, password: password };
    var xhr = vbotCreateXhr();
    xhr.open("POST", url, true);
    xhr.setRequestHeader("Content-Type", "application/json");
    xhr.setRequestHeader("Accept", "*/*");
    xhr.setRequestHeader("Accept-Language", "vi-VN;q=1.0, en-VN;q=0.9");
    xhr.setRequestHeader("Language-Code", "vi");
    xhr.setRequestHeader("Timezone", "Asia/Ho_Chi_Minh");
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var responseData = JSON.parse(xhr.responseText);
                    if (responseData.code === 200) {
                        loading('hide');
                        show_message("<center class='text-success'>Xác thực Thành Công</center><br/>- " + responseData.data.tts_voice.sample_text);
                    } else {
                        loading('hide');
                        show_message("Xác thực thất bại: " + responseData + "<br/>Kiểm tra lại tài khoản hoặc mật khẩu");
                    }
                } catch (e) {
                    loading('hide');
                    show_message("Lỗi xử lý phản hồi json từ server:" + e);
                }
            } else {
                loading('hide');
                show_message("Lỗi kết nối: " + xhr.status + "<br/>Kiểm tra lại tài khoản hoặc mật khẩu");
            }
        }
    };
    xhr.send(JSON.stringify(data));
}

//Kiểm tra kết nối Socket Server Streaming
function connectWebSocketAndSendID() {
    const url = document.getElementById("url_server_streaming_audio_socket").value;
    if (!url) {
        console.error("Vui lòng nhập URL Server WebSocket!");
        return;
    }
    const ws = new WebSocket(url);
    ws.onopen = function () {
        show_message('Kết nối WebSocket thành công tới Server: ' + url);
        const sessionId = Math.random().toString(36).substring(2, 10);
        ws.send("VBot_Tester_Socket_Connect_" + sessionId);
        ws.close();
    };
    ws.onerror = function (error) {
        show_message("Lỗi kết nối tới Socket Server Streaming: " + error);
    };
    ws.onclose = function (event) {
        //console.log("Kết nối WebSocket đã đóng:", event.code, event.reason);
    };
}

function show_create_audio_WakeUP_Reply() {
    const resultDiv = document.getElementById("displayResults_create_audio_WakeUP_Reply");
    resultDiv.style.display = "block";
}

function handleAudioReplyType() {
    const type = document.getElementById("audio_reply_type").value;
    const contentDiv = document.getElementById("tts_audio_reply_options");
    if (type === "wakeup_reply_tts_gcloud") {
        contentDiv.innerHTML =
            '<div class="form-floating mb-3">' +
            '<input type="number" min="0.25" step="0.25" max="4.0" class="form-control border-success" name="create_tts_ggcloud_WakeUP_Reply_speed" id="create_tts_ggcloud_WakeUP_Reply_speed" value="1.0">' +
            '<label for="create_tts_ggcloud_WakeUP_Reply_speed" class="form-label">Tốc độ đọc:</label>' +
            '</div>' +
            '<div class="input-group mb-3">' +
            '<div class="form-floating">' +
            '<select name="create_tts_ggcloud_WakeUP_Reply_voice_name" id="tts_audio_reply_voice_name" class="form-select border-success">' +
            '<option>Đang tải danh sách...</option>' +
            '</select>' +
            '<label for="tts_audio_reply_voice_name">Giọng đọc:</label>' +
            '</div>' +
            '<button type="button" name="load_list_gcloud_tts" id="load_list_gcloud_tts" class="btn btn-primary" onclick="load_list_GoogleVoices_tts(\'tts_audio_reply\', \'ok\')" title="Tải danh sách giọng đọc TTS GCloud"><i class="bi bi-list-ul"></i></button>' +
            '<button type="button" class="btn btn-success" onclick="play_tts_sample_gcloud(\'tts_audio_reply_voice_name\')"><i class="bi bi-play-circle"></i></button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button>' +
            '</div>' +
            '<div class="form-floating mb-3">' +
            '<textarea type="text" class="form-control border-success" style="height: 100px;" name="tts_audio_reply_input_text" id="tts_audio_reply_input_text"></textarea>' +
            '<label for="tts_audio_reply_input_text" class="form-label">Nhập nội dung văn bản cần tạo file âm thanh</label>' +
            '</div>' +
            '<div class="input-group mb-3 border-success" id="showww_tts_audio_reply_output_path" style="display: none;"><span class="input-group-text border-danger">File Âm Thanh:</span>' +
            '<input type="text" id="tts_audio_reply_output_path" name="tts_audio_reply_output_path" class="form-control border-danger" readonly placeholder="Đường dẫn file âm thanh">' +
            '<button type="button" class="btn btn-primary border-danger" id="btn_play_audio_reply_out_p" onclick="playAudio(\'\')" title="Nghe thử file âm thanh vừa tạo"><i class="bi bi-megaphone"></i> Nghe Thử</button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button>' +
            '<button type="button" class="btn btn-warning border-danger" id="btn_download_audio_reply_out_p" title="Tải Xuống File Âm Thanh" onclick="downloadFile(\'\')"><i class="bi bi-download"></i></button>' +
            '</div>' +
            '<center>' +
            '<button type="button" class="btn btn-primary rounded-pill" onclick="createAudio_Wakeup_reply(\'tts_ggcloud\')" title="Tạo File âm thanh"> Tạo Âm Thanh</button> ' +
            ' <button type="button" class="btn btn-success rounded-pill" id="add_use_this_wakeup_reply_sound" onclick="use_this_wakeup_reply_sound(\'\')" title="Sử Dụng Âm Thanh Này"> Sử Dụng Âm Thanh Này</button> ' +
            '</center>';
        //Gọi hàm tải danh sách giọng đọc
        load_list_GoogleVoices_tts("tts_audio_reply", "ok");
    } else if (type === "wakeup_reply_tts_zalo") {
        contentDiv.innerHTML =
            '<div class="form-floating mb-3">' +
            '<input type="number" min="0.8" step="0.1" max="1.2" class="form-control border-success" name="create_tts_zalo_WakeUP_Reply_speed" id="create_tts_zalo_WakeUP_Reply_speed" value="1.0">' +
            '<label for="create_tts_zalo_WakeUP_Reply_speed" class="form-label">Tốc độ đọc:</label>' +
            '</div>' +
            '<div class="input-group mb-3">' +
            '<div class="form-floating">' +
            '<select name="create_tts_zalo_WakeUP_Reply_voice_name" id="create_tts_zalo_WakeUP_Reply_voice_name" class="form-select border-success">' +
            '<option value="1" selected>Nữ Miền Nam 1</option>' +
            '<option value="2">Nữ Miền Bắc 1</option>' +
            '<option value="3">Nam Miền Nam</option>' +
            '<option value="4">Nam Miền Bắc</option>' +
            '<option value="5">Nữ Miền Bắc 2</option>' +
            '<option value="6">Nữ Miền Nam 2</option>' +
            '</select>' +
            '<label for="create_tts_zalo_WakeUP_Reply_voice_name">Giọng đọc:</label>' +
            '</div>' +
            '</div>' +
            '<div class="form-floating mb-3">' +
            '<textarea type="text" class="form-control border-success" style="height: 100px;" name="tts_audio_reply_input_text" id="tts_audio_reply_input_text"></textarea>' +
            '<label for="tts_audio_reply_input_text" class="form-label">Nhập nội dung văn bản cần tạo file âm thanh</label>' +
            '</div>' +
            '<div class="input-group mb-3 border-success" id="showww_tts_audio_reply_output_path" style="display: none;"><span class="input-group-text border-danger">File Âm Thanh:</span>' +
            '<input type="text" id="tts_audio_reply_output_path" name="tts_audio_reply_output_path" class="form-control border-danger" readonly placeholder="Đường dẫn file âm thanh">' +
            '<button type="button" class="btn btn-primary border-danger" id="btn_play_audio_reply_out_p" onclick="playAudio(\'\')" title="Nghe thử file âm thanh vừa tạo"><i class="bi bi-megaphone"></i> Nghe Thử</button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button>' +
            '<button type="button" class="btn btn-warning border-danger" id="btn_download_audio_reply_out_p" title="Tải Xuống File Âm Thanh" onclick="downloadFile(\'\')"><i class="bi bi-download"></i></button>' +
            '</div>' +
            '<center>' +
            '<button type="button" class="btn btn-primary rounded-pill" onclick="createAudio_Wakeup_reply(\'tts_zalo\')" title="Tạo File âm thanh"> Tạo Âm Thanh</button> ' +
            ' <button type="button" class="btn btn-success rounded-pill" id="add_use_this_wakeup_reply_sound" onclick="use_this_wakeup_reply_sound(\'\')" title="Sử Dụng Âm Thanh Này"> Sử Dụng Âm Thanh Này</button> ' +
            '</center>';
    } else if (type === "wakeup_reply_tts_edge") {
        let edgeWakeupOptionsHtml = '';
        if (Array.isArray(window.edgeVoices) && window.edgeVoices.length > 0) {
            window.edgeVoices.forEach(function (v) {
                const genderVi = v.gender === "FEMALE" ? "Nữ" : (v.gender === "MALE" ? "Nam" : v.gender);
                const selectedAttr = (v.name === "vi-VN-HoaiMyNeural") ? " selected" : "";
                edgeWakeupOptionsHtml += '<option value="' + vbotEscapeHtml(v.name) + '"' + selectedAttr + '>[' + vbotEscapeHtml(v.language_code) + '] ' + vbotEscapeHtml(v.name) + ' (' + vbotEscapeHtml(genderVi) + ')</option>';
            });
        } else {
            edgeWakeupOptionsHtml =
                '<option value="vi-VN-HoaiMyNeural" selected>Giọng nữ - Hoài My</option>' +
                '<option value="vi-VN-NamMinhNeural">Giọng nam - Nam Minh</option>';
        }
        contentDiv.innerHTML =
            '<div class="form-floating mb-3">' +
            '<input type="number" min="0.5" step="0.1" max="2.0" class="form-control border-success" id="create_tts_edge_WakeUP_Reply_speed" value="1.0">' +
            '<label for="create_tts_edge_WakeUP_Reply_speed" class="form-label">Tốc độ đọc:</label>' +
            '</div>' +
            '<div class="form-floating mb-3">' +
            '<select id="create_tts_edge_WakeUP_Reply_voice_name" class="form-select border-success">' +
            edgeWakeupOptionsHtml +
            '</select>' +
            '<label for="create_tts_edge_WakeUP_Reply_voice_name">Giọng đọc Edge TTS:</label>' +
            '</div>' +
            '<div class="form-floating mb-3">' +
            '<textarea class="form-control border-success" style="height: 100px;" id="tts_audio_reply_input_text"></textarea>' +
            '<label for="tts_audio_reply_input_text" class="form-label">Nhập nội dung văn bản cần tạo file âm thanh</label>' +
            '</div>' +
            '<div class="input-group mb-3 border-success" id="showww_tts_audio_reply_output_path" style="display: none;">' +
            '<span class="input-group-text border-danger">File Âm Thanh:</span>' +
            '<input type="text" id="tts_audio_reply_output_path" class="form-control border-danger" readonly>' +
            '<button type="button" class="btn btn-primary border-danger" id="btn_play_audio_reply_out_p"><i class="bi bi-megaphone"></i> Nghe Thử</button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button>' +
            '<button type="button" class="btn btn-warning border-danger" id="btn_download_audio_reply_out_p"><i class="bi bi-download"></i></button>' +
            '</div>' +
            '<center>' +
            '<button type="button" class="btn btn-primary rounded-pill" onclick="createAudio_Wakeup_reply(\'tts_edge\')">Tạo Âm Thanh</button> ' +
            '<button type="button" class="btn btn-success rounded-pill" id="add_use_this_wakeup_reply_sound">Sử Dụng Âm Thanh Này</button>' +
            '</center>';
    } else {
        contentDiv.innerHTML = "";
    }
}

//Xác Thực Liên Kết với Server XiaoZhi
async function xiaozhi_active_device_info() {
    loading("show");
    const id_otaUrl = document.getElementById("xiaozhi_ota_version_url");
    var otaUrl;
    if (!id_otaUrl) {
        show_message("Không tìm thấy phần tử có id 'xiaozhi_ota_version_url'");
    } else {
        otaUrl = id_otaUrl.value.trim();
        if (!otaUrl) {
            show_message("Link/URL OTA Server Gđang bị trống, không có dữ liệu");
        } else {
            if (!otaUrl.endsWith("/")) {
                otaUrl = otaUrl + "/";
            }
        }
    }
    const localUrl = "includes/php_ajax/Scanner.php?XiaoZhi_Active&action=get_device_info";
    try {
        showMessagePHP("Đang lấy thông tin thiết bị phần cứng...", 3);
        const response = await vbotFetchWithTimeout(localUrl, { method: "GET" }, 30000);
        if (!response.ok) throw new Error("HTTP Error " + response.status);
        const deviceInfo = await response.json();
        //console.log("deviceInfo:", JSON.stringify(deviceInfo, null, 2));
        showMessagePHP("Lấy thông tin thiết bị thành công", 3);
        if (!deviceInfo || Object.keys(deviceInfo).length === 0 || !deviceInfo.success) {
            loading("hide");
            show_message("<b class='text-danger'>Không lấy được thông tin phần cứng thiết bị</b>");
            return;
        }
        const headers = {
            "Device-Id": deviceInfo.mac_address,
            "Client-Id": deviceInfo.machine_id,
            "Content-Type": "application/json",
        };
        const payload = {
            application: {
                //version: "VBot-" + deviceInfo.version_program,
                version: deviceInfo.version_program,
                elf_sha256: deviceInfo.hmac_key,
            },
            board: {
                //type: "demo",
                type: deviceInfo.device_model,
                name: deviceInfo.device_model,
                ip: deviceInfo.ip_address,
                mac: deviceInfo.mac_address,
            },
        };
        showMessagePHP("Tiến hành gửi thông tin dữ liệu lên máy chủ...", 3);
        const otaResponse = await vbotFetchWithTimeout(otaUrl, {
            method: "POST",
            headers: headers,
            body: JSON.stringify(payload),
        });
        const result = await otaResponse.json();
        //console.log("result:", JSON.stringify(result, null, 2));
        //Kiểm tra activation
        if (result?.activation?.challenge) {
            showMessagePHP("Đang tiến hành kích hoạt thiết bị này với máy chủ", 3);
            const challenge = result.activation.challenge;
            const active_number_code = result.activation.code;
            const hmacUrl = "includes/php_ajax/Scanner.php?XiaoZhi_Active&action=signature_hmac&challenge=" + encodeURIComponent(challenge);
            showMessagePHP("Gửi yêu cầu lấy HMAC...", 3);
            const hmacResponse = await vbotFetchWithTimeout(hmacUrl, {}, 30000);
            const hmacData = await hmacResponse.json();
            showMessagePHP("Đã ký Signature HMAC với thiết bị này thành công", 3);
            //Gửi activate và chờ nhập mã kích hoạt
            const activateUrl = otaUrl + "activate";
            const activatePayload = {
                Payload: {
                    algorithm: "hmac-sha256",
                    serial_number: deviceInfo.serial_number,
                    challenge: challenge,
                    hmac: hmacData.signature
                }
            };
            let activationCode = null;
            let waiting = true;
            showMessagePHP("Đang tiến hành gửi thông tin kích hoạt thiết bị này tới Máy Chủ, Vui Lòng Đợi Mã Kích Hoạt", 15);
            show_message("<b>Đang tiến hành gửi thông tin kích hoạt thiết bị này tới Máy Chủ, Vui Lòng Đợi Mã Kích Hoạt...</b>");
            while (waiting) {
                const activateResp = await vbotFetchWithTimeout(activateUrl, {
                    method: "POST",
                    headers: headers,
                    body: JSON.stringify(activatePayload)
                });
                if (activateResp.status === 202) {
                    showMessagePHP("Đang chờ nhập mã kích hoạt: " + active_number_code, 5);
                    show_message("<b class='text-danger'>Mã Kích Hoạt Thiết Bị Của Bạn Là: <h5><center>" + active_number_code + "</center> Vui Lòng truy Cập: " + (result.activation.message.replace(/(\r?\n|\\n)(.*)/, " và nhập mã: $2")) + "</h5></b>-Vui Lòng Nhập Mã Kích Hoạt Này Trên Trang Chủ Của Server");
                    await new Promise(r => setTimeout(r, 3000));
                }
				else if (activateResp.status === 200) {
					loading("hide");
					const textResponse = await activateResp.text();
					const trimmed = textResponse.trim();
					let activateResult = {};
					let isJson = false;
					if ((trimmed.startsWith("{") && trimmed.endsWith("}")) || (trimmed.startsWith("[") && trimmed.endsWith("]"))) {
						try {
							activateResult = JSON.parse(trimmed);
							isJson = true;
						} catch (err) {
							show_message('Lỗi giải mã dữ liệu json trả về khi kích hoạt thiết bị tới máy chủ Servver: '+err);
						}
					}
					if (isJson || trimmed.toLowerCase() === "success") {
						waiting = false;
						show_message("<b class='text-success'>Đã Kích Hoạt, Liên Kết Thiết Bị Này Thành Công Với Máy Chủ Server: "+activateUrl+"</b>");
						const logData = {
							firmware_version: result.firmware.version,
							activation_status: true,
							client_id: deviceInfo.machine_id,
							mac_address: deviceInfo.mac_address,
							websocket_token: result.websocket.token,
							websocket_url: result.websocket.url,
							mqtt: result.mqtt,
							activation_code: active_number_code,
							device_id: activateResult.device_id || "",
							serial_number: deviceInfo.serial_number,
							hmac_signature: hmacData.signature
						};
						vbotFetchWithTimeout("includes/php_ajax/Scanner.php", {
							method: "POST",
							headers: {
								"Content-Type": "application/x-www-form-urlencoded",
								"X-CSRF-Token": window.VBOT_CSRF_TOKEN || ""
							},
							body: new URLSearchParams({xiaozhi: "1", action: "active_success_save_data", json_data: JSON.stringify(logData)}),
						})
						.then(res => res.json().catch(() => ({})))
						.then(data => {
							loading("hide");
							if (data?.success) {
								show_message('<b class="text-success">' + (data.message || 'Đã lưu dữ liệu kích hoạt thành công') + '</b>');
								setTimeout(() => location.reload(), 5000);
							} else {
								show_message('<b class="text-danger">' + (data?.message || 'Không thể lưu dữ liệu kích hoạt') + '</b>');
							}
						})
						.catch(err => {
							loading("hide");
							show_message('<b class="text-warning">Kích hoạt thành công, nhưng lỗi khi lưu dữ liệu: ' + err + '</b>');
						});
					} else {
						show_message("<b class='text-danger'>Lỗi xác thực kích hoạt: Dữ liệu phản hồi không hợp lệ</b>: "+textResponse);
					}
				}
				else {
                    loading("hide");
                    const errText = await activateResp.text();
                    waiting = false;
                    show_message("Xảy ra lỗi khi kích hoạt, liên kết thiết bị: " + activateResp.status + " " + errText);
                }
            }
        } else {
            loading("hide");
            show_message("<b class='text-success'>Thiết bị đã được liên kết với máy chủ Server, Hãy tải lại trang này để làm mới dữ liệu cấu hình</b>");
            xiaozhi_activation_status_true();
        }
    } catch (error) {
        loading("hide");
        show_message("Lỗi khi gửi hoặc nhận dữ liệu: " + error);
    }
}

//Cấu hình, thành động thao tác với xiaozhi
function xiaozhi_action(action, confirmText, callback) {
    if (!confirm(confirmText)) return;
    loading('show');
    var xhr = vbotCreateXhr();
    xhr.open("POST", "includes/php_ajax/Scanner.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            loading('hide');
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        callback(true, response.message);
                    } else {
                        callback(false, response.message);
                    }
                } catch (e) {
                    callback(false, "Lỗi khi đọc phản hồi từ server: " + e.message);
                }
            } else {
                callback(false, "Lỗi kết nối server (HTTP " + xhr.status + ")");
            }
        }
    };
    xhr.send("xiaozhi=1&action=" + encodeURIComponent(action));
}

//Hủy liên kết và đặt lại cấu hình
function xiaozhi_unlink_reset_data() {
    xiaozhi_action(
        "unlink_reset_data",
        "-Bạn có chắc chắn muốn hủy liên kết và đặt lại dữ liệu cấu hình XiaoZhi này không?\n\n-Khi được đặt lại, bạn cần truy cập trang chủ Server để xóa thiết bị đã liên kết này",
        function (success, msg) {
            if (success) {
                if (confirm('-' + msg + "\n\n - Nhấn OK để áp dụng và tải lại trang này")) {
                    location.reload();
                }
            } else {
                show_message("Lỗi: " + msg);
            }
        }
    );
}

//Đặt lại activation_status = false
function xiaozhi_activation_status_false() {
    xiaozhi_action(
        "activation_status_false",
        "-Bạn có chắc chắn muốn chạy lại liên kết xác thực với máy chủ không?",
        function (success, msg) {
            show_message(msg);
        }
    );
}

//Đặt lại activation_status = true
function xiaozhi_activation_status_true() {
    xiaozhi_action(
        "activation_status_true",
        "-Bạn có chắc chắn muốn chạy lại liên kết xác thực với máy chủ không?",
        function (success, msg) {
            showMessagePHP(msg, 5);
        }
    );
}

//Xiaozhi Lấy Phiên Bản Client Mới Nhất
function xiaozhi_getLatestVersion() {
	loading('show');
    var xhr = vbotCreateXhr();
    xhr.open("GET", "https://api.github.com/repos/78/xiaozhi-esp32/releases/latest", true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                var data = JSON.parse(xhr.responseText);
                var version = (data.tag_name || "").replace(/^v/i, "");
                var input = document.getElementById("xiaozhi_version_active");
                if (input) {
                    input.value = version;
                }
				showMessagePHP('XiaoZhi Phiên Bản Client Mới Nhất: '+version, 5);
				loading('hide');
            } catch (e) {
				loading('hide');
				show_message('Lỗi giải mã dữ liệu json: '+e);
            }
        }
    };
    xhr.send();
}

//Lấy token zai_did tts_default
function get_token_tts_default_zai_did() {
    const xhr = vbotCreateXhr();
    xhr.open('GET', 'includes/php_ajax/Check_Connection.php?get_token_tts_default_zai_did', true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    const zaiDid = response.zai_did;
                    const expires = response.expires_zai_did;
                    document.getElementById('authentication_zai_did').value = zaiDid;
                    document.getElementById('expires_zai_did').value = expires;
                    showMessagePHP(response.message, 5);
                } else {
                    show_message(response.message);
                }
            } catch (e) {
                show_message(e);
            }
        }
    };
    xhr.send();
}

//Lấy danh sách giọng đọc của Google từ web
function voice_name_gcloud_get() {
	loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('GET', 'includes/php_ajax/Check_Connection.php?get_ggcloud_voice_name', true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
					loading('hide');
                    showMessagePHP(response.message, 5);
					load_list_GoogleVoices_tts('tts_ggcloud', 'ok')
					load_list_GoogleVoices_tts('tts_ggcloud_key', 'ok')
                } else {
					loading('hide');
                    show_message(response.message);
                }
            } catch (e) {
				loading('hide');
                show_message(e);
            }
        }
    };
    xhr.send();
}

//Cập nhật lại dropdown Ngôn ngữ + Giọng đọc Edge TTS ngay bằng JavaScript (không reload trang)
function refresh_EdgeLanguageAndVoiceUI(voicesList) {
    if (!Array.isArray(voicesList) || voicesList.length === 0) {
        return;
    }
    window.edgeVoices = voicesList;
    const langMap = {};
    voicesList.forEach(function (item) {
        const code = item.language_code || '';
        const lang = item.language || code;
        if (code && !langMap[code]) {
            langMap[code] = lang + ' (' + code + ')';
        }
    });
    const sortedCodes = Object.keys(langMap).sort(function (a, b) {
        if (a === 'vi-VN') return -1;
        if (b === 'vi-VN') return 1;
        return langMap[a].localeCompare(langMap[b]);
    });

    ['tts_edge_language_code', 'tts_edge_ssml_language_code'].forEach(function (selectId) {
        const sel = document.getElementById(selectId);
        if (!sel) return;
        const prevLang = sel.value || 'vi-VN';
        sel.innerHTML = '';
        const allOpt = document.createElement('option');
        allOpt.value = 'ALL';
        allOpt.textContent = 'Tất cả ngôn ngữ (' + voicesList.length + ' giọng đọc)';
        if (prevLang === 'ALL') allOpt.selected = true;
        sel.appendChild(allOpt);

        sortedCodes.forEach(function (code) {
            const opt = document.createElement('option');
            opt.value = code;
            opt.textContent = langMap[code];
            if (code === prevLang) opt.selected = true;
            sel.appendChild(opt);
        });
        if (!sel.value) {
            sel.value = sortedCodes.indexOf('vi-VN') !== -1 ? 'vi-VN' : 'ALL';
        }
        const lbl = document.querySelector('label[for="' + selectId + '"]');
        if (lbl) {
            lbl.textContent = 'Ngôn Ngữ (' + sortedCodes.length + ' khu vực):';
        }
    });

    if (typeof load_list_EdgeVoices_tts === 'function') {
        load_list_EdgeVoices_tts('tts_edge', false);
        load_list_EdgeVoices_tts('tts_edge_ssml', false);
    }
}

//Cập nhật danh sách giọng đọc Microsoft Edge TTS từ máy chủ Microsoft
function voice_name_edge_get() {
    loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('GET', 'includes/php_ajax/Check_Connection.php?get_edge_voice_name', true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            loading('hide');
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        if (Array.isArray(response.voices) && response.voices.length > 0) {
                            refresh_EdgeLanguageAndVoiceUI(response.voices);
                            showMessagePHP(response.message, 5);
                        } else {
                            fetch('includes/other_data/list_voices_tts_edge.json?t=' + Date.now(), { cache: 'no-store' })
                                .then(function (r) { return r.json(); })
                                .then(function (freshVoices) {
                                    refresh_EdgeLanguageAndVoiceUI(freshVoices);
                                    showMessagePHP(response.message, 5);
                                })
                                .catch(function () {
                                    showMessagePHP(response.message, 5);
                                });
                        }
                    } else {
                        show_message(response.message || 'Không thể cập nhật danh sách giọng Edge TTS');
                    }
                } catch (e) {
                    show_message(e);
                }
            } else {
                show_message('Lỗi HTTP ' + xhr.status + ' khi cập nhật danh sách giọng Edge TTS');
            }
        }
    };
    xhr.send();
}

//Lấy Model Gemini
function get_model_gemini() {
    const keyInput = document.getElementById("google_gemini_key");
    const versionSelect = document.getElementById("gemini_api_version");
    if (!keyInput) {
		show_message("Không tìm thấy input ID: google_gemini_key");
        return;
    }
    if (!versionSelect) {
        show_message("Không tìm thấy select ID: gemini_api_version");
        return;
    }
    const geminiKey = keyInput.value.trim().split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean)[0] || '';
    const geminiVersion = versionSelect.value;
    if (!geminiKey) {
        show_message("Gemini API Key chưa được nhập hoặc không hợp lệ!");
        return;
    }
    if (!geminiVersion) {
        show_message("Gemini Phiên Bản API chưa được nhập hoặc không hợp lệ!");
        return;
    }
	loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Check_Connection.php', true);
    xhr.timeout = 20000;
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
					loading('hide');
					loadGeminiModelsXHR();
                    showMessagePHP(response.message, 5);
                } else {
					loading('hide');
                    show_message(response.message);
                }
            } catch (e) {
				loading('hide');
                show_message(e);
            }
        } else if (xhr.readyState === 4) {
            loading('hide');
            show_message('Không thể lấy danh sách Gemini Model, HTTP ' + xhr.status);
        }
    };
    xhr.onerror = function() {
        loading('hide');
        show_message('Không thể kết nối để lấy danh sách Gemini Model');
    };
    xhr.ontimeout = function() {
        loading('hide');
        show_message('Yêu cầu lấy danh sách Gemini Model đã quá thời gian 20 giây');
    };
    xhr.send('get_model_gemini=1&apikey=' + encodeURIComponent(geminiKey) + '&version_api=' + encodeURIComponent(geminiVersion));
}

function get_model_groq() {
    const keyInput = document.getElementById("groq_ai_api_key");
    if (!keyInput) {
        show_message("Không tìm thấy ô nhập API Key Groq (ID: groq_ai_api_key)");
        return;
    }
    const rawKeys = keyInput.value.trim();
    const firstKey = rawKeys.split(/\r?\n/).map(function (s) { return s.trim(); }).filter(Boolean)[0] || '';
    if (!firstKey) {
        show_message("Vui lòng nhập ít nhất 1 Groq API Key trước khi tải danh sách Model!");
        return;
    }
    loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Check_Connection.php', true);
    xhr.timeout = 20000;
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            loading('hide');
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    const selectEl = document.getElementById("groq_ai_model_name");
                    if (selectEl && Array.isArray(response.models) && response.models.length > 0) {
                        const currentValue = selectEl.value;
                        selectEl.innerHTML = "";
                        response.models.forEach(function (model) {
                            const opt = document.createElement("option");
                            opt.value = model;
                            opt.textContent = model;
                            if (model === currentValue) {
                                opt.selected = true;
                            }
                            selectEl.appendChild(opt);
                        });
                        if (currentValue && !response.models.includes(currentValue)) {
                            const keepOpt = document.createElement("option");
                            keepOpt.value = currentValue;
                            keepOpt.textContent = currentValue;
                            keepOpt.selected = true;
                            selectEl.insertBefore(keepOpt, selectEl.firstChild);
                        }
                    }
                    showMessagePHP(response.message, 5);
                } else {
                    show_message(response.message || 'Không thể lấy danh sách Groq Model');
                }
            } catch (e) {
                show_message(e);
            }
        } else if (xhr.readyState === 4) {
            loading('hide');
            try {
                const errResp = JSON.parse(xhr.responseText);
                show_message(errResp.message || ('Không thể lấy danh sách Groq Model, HTTP ' + xhr.status));
            } catch (_) {
                show_message('Không thể lấy danh sách Groq Model, HTTP ' + xhr.status);
            }
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Không thể kết nối để lấy danh sách Groq Model');
    };
    xhr.ontimeout = function () {
        loading('hide');
        show_message('Yêu cầu lấy danh sách Groq Model đã quá thời gian 20 giây');
    };
    xhr.send('get_model_groq=1&apikey=' + encodeURIComponent(firstKey));
}

function check_groq_quota() {
    const keyInput = document.getElementById("groq_ai_api_key");
    const modelSelect = document.getElementById("groq_ai_model_name");
    const urlInput = document.getElementById("groq_ai_url");
    const resultBox = document.getElementById("groq_quota_result_box");
    if (!keyInput) {
        show_message("Không tìm thấy ô nhập API Key Groq (ID: groq_ai_api_key)");
        return;
    }
    const rawKeys = keyInput.value.trim();
    if (!rawKeys) {
        show_message("Vui lòng nhập ít nhất 1 API Key Groq trước khi kiểm tra hạn mức!");
        return;
    }
    const modelName = modelSelect ? modelSelect.value : 'openai/gpt-oss-20b';
    const apiUrl = urlInput ? urlInput.value.trim() : 'https://api.groq.com/openai/v1/chat/completions';
    loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Check_Connection.php', true);
    xhr.timeout = 30000;
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) return;
        loading('hide');
        if (xhr.status !== 200) {
            try {
                const errResp = JSON.parse(xhr.responseText);
                show_message(errResp.message || ('Không thể kiểm tra hạn mức Groq, HTTP ' + xhr.status));
            } catch (_) {
                show_message('Không thể kiểm tra hạn mức Groq, HTTP ' + xhr.status);
            }
            return;
        }
        try {
            const response = JSON.parse(xhr.responseText);
            if (!response.success) {
                show_message(response.message || 'Kiểm tra hạn mức Groq thất bại');
                return;
            }
            if (resultBox) {
                let html = '<div class="table-responsive mt-2"><table class="table table-sm table-bordered table-striped mb-0 bg-white">';
                html += '<thead class="table-dark"><tr><th>#</th><th>API Key</th><th>Trạng Thái</th><th>Lượt còn / Ngày</th><th>Token còn / Phút</th><th>Reset sau</th></tr></thead><tbody>';
                (response.results || []).forEach(function (row) {
                    const badgeClass = row.ok ? 'bg-success' : (row.http_code === 429 ? 'bg-warning text-dark' : 'bg-danger');
                    const reqText = (row.remaining_requests !== null && row.limit_requests !== null)
                        ? (row.remaining_requests + ' / ' + row.limit_requests)
                        : '-';
                    const tokText = (row.remaining_tokens !== null && row.limit_tokens !== null)
                        ? (row.remaining_tokens + ' / ' + row.limit_tokens)
                        : '-';
                    const resetText = row.reset_requests ? String(row.reset_requests) : '-';
                    html += '<tr>'
                        + '<td>' + row.index + '</td>'
                        + '<td><code>' + String(row.key || '') + '</code></td>'
                        + '<td><span class="badge ' + badgeClass + '">' + String(row.status || '') + '</span></td>'
                        + '<td class="fw-semibold text-primary">' + reqText + '</td>'
                        + '<td class="fw-semibold text-success">' + tokText + '</td>'
                        + '<td>' + resetText + '</td>'
                        + '</tr>';
                });
                html += '</tbody></table></div>';
                resultBox.innerHTML = html;
                resultBox.style.display = '';
            }
            showMessagePHP(response.message, 5);
        } catch (e) {
            show_message('Lỗi đọc dữ liệu phản hồi: ' + e.message);
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Không thể kết nối để kiểm tra hạn mức Groq');
    };
    xhr.ontimeout = function () {
        loading('hide');
        show_message('Yêu cầu kiểm tra hạn mức Groq đã quá thời gian 30 giây');
    };
    xhr.send(
        'check_groq_quota=1'
        + '&apikeys=' + encodeURIComponent(rawKeys)
        + '&model_name=' + encodeURIComponent(modelName)
        + '&api_url=' + encodeURIComponent(apiUrl)
    );
}

function clear_ai_memory_file() {
    if (!confirm('Bạn có chắc chắn muốn xóa sạch toàn bộ Trí Nhớ AI và Danh Sách Mua Sắm không?')) {
        return;
    }
    loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Check_Connection.php', true);
    xhr.timeout = 15000;
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) return;
        loading('hide');
        try {
            const resp = JSON.parse(xhr.responseText);
            if (xhr.status === 200 && resp.success) {
                showMessagePHP(resp.message, 5);
            } else {
                show_message(resp.message || ('Không thể xóa Trí Nhớ AI, HTTP ' + xhr.status));
            }
        } catch (_) {
            show_message('Không thể xóa Trí Nhớ AI, HTTP ' + xhr.status);
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Lỗi kết nối khi xóa Trí Nhớ AI');
    };
    xhr.send('clear_ai_memory=1');
}

function clear_ai_intent_cache_file() {
    if (!confirm('Bạn có chắc chắn muốn xóa sạch Bộ Đệm Lệnh AI Cục Bộ (ai_intent_cache.json) không?')) {
        return;
    }
    loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Check_Connection.php', true);
    xhr.timeout = 15000;
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) return;
        loading('hide');
        try {
            const resp = JSON.parse(xhr.responseText);
            if (xhr.status === 200 && resp.success) {
                showMessagePHP(resp.message, 5);
            } else {
                show_message(resp.message || ('Không thể xóa Bộ Đệm Lệnh AI, HTTP ' + xhr.status));
            }
        } catch (_) {
            show_message('Không thể xóa Bộ Đệm Lệnh AI, HTTP ' + xhr.status);
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Lỗi kết nối khi xóa Bộ Đệm Lệnh AI');
    };
    xhr.send('clear_ai_intent_cache=1');
}

//Load Gemini Model cập nhật vào thẻ select
function loadGeminiModelsXHR() {
    const webuiRootPath = String(window.VBOT_WEBUI_ROOT_PATH || '').replace(/[\\/]+$/, '');
    if (!webuiRootPath) {
        show_message("Không xác định được thư mục WebUI để đọc danh sách Gemini");
        return;
    }
    const modelListPath = webuiRootPath + '/includes/other_data/gemini_model_list.json';
    const url = "includes/php_ajax/Show_file_path.php?read_file_path&file=" + encodeURIComponent(modelListPath);
    const selectEl = document.getElementById("gemini_models_name");
    if (!selectEl) {
        show_message("Không tìm thấy thẻ select có ID: gemini_models_name");
        return;
    }
    loading('show');
    const currentValue = selectEl.value;
    const xhr = vbotCreateXhr();
    xhr.open("GET", url, true);
    xhr.setRequestHeader("Cache-Control", "no-cache");
    xhr.onreadystatechange = function () {
        if (xhr.readyState !== 4) return;
        loading('hide');
        if (xhr.status !== 200) {
            show_message("Không tải được file JSON: " + xhr.status);
            return;
        }
        let response;
        try {
            response = JSON.parse(xhr.responseText);
        } catch (e) {
            show_message("JSON không hợp lệ: " + e.message);
            return;
        }
        if (
            !response.data ||
            !response.data.gemini_models ||
            !Array.isArray(response.data.gemini_models)
        ) {
            show_message("Không có gemini_models trong JSON");
            return;
        }
        const models = response.data.gemini_models;
        selectEl.innerHTML = "";
        models.forEach(function (model) {
            const opt = document.createElement("option");
            opt.value = model;
            opt.textContent = model;
            if (model === currentValue) {
                opt.selected = true;
            }
            selectEl.appendChild(opt);
        });
        if (!selectEl.value && selectEl.options.length > 0) {
            selectEl.selectedIndex = 0;
        }
    };
    xhr.send(null);
}

//Tạo file âm thanh tts gcloud
function createAudio_Wakeup_reply(source_tts) {
    loading('show');
    const text = document.getElementById("tts_audio_reply_input_text").value.trim();
    if (!text) {
        loading('hide');
        showMessagePHP("Vui lòng nhập nội dung để tạo âm thanh", 5);
        return;
    }
    const ttsParams = new URLSearchParams({
        create_tts_audio: "1",
        source_tts: source_tts,
        text: text
    });
    if (source_tts === 'tts_ggcloud') {
        const speed = document.getElementById("create_tts_ggcloud_WakeUP_Reply_speed").value;
        const voiceName = document.getElementById("tts_audio_reply_voice_name").value;
        ttsParams.set("language_code", "vi-VN");
        ttsParams.set("speaking_rate", speed);
        ttsParams.set("voice_name", voiceName);
    }
    else if (source_tts === 'tts_zalo') {
        const speakerId = document.getElementById("create_tts_zalo_WakeUP_Reply_voice_name").value;
        const speakerSpeed = document.getElementById("create_tts_zalo_WakeUP_Reply_speed").value;
        ttsParams.set("speaker_id", speakerId);
        ttsParams.set("speaker_speed", speakerSpeed);
        ttsParams.set("encode_type", "1");
    } else if (source_tts === 'tts_edge') {
        const voiceName = document.getElementById("create_tts_edge_WakeUP_Reply_voice_name").value;
        const speakingRate = document.getElementById("create_tts_edge_WakeUP_Reply_speed").value;
        ttsParams.set("voice_name", voiceName);
        ttsParams.set("speaking_rate", speakingRate);
    }
    const xhr = vbotCreateXhr();
    xhr.open("POST", "includes/php_ajax/TTS_Audio_Create.php", true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
    xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            try {
                const data = JSON.parse(xhr.responseText);
                if (xhr.status === 200) {
                    if (data.success) {
                        showMessagePHP(data.message || "Tạo file âm thanh thành công", 5);
                        const filePathInput = document.getElementById("tts_audio_reply_output_path");
                        const showww_reply_output_path = document.getElementById("showww_tts_audio_reply_output_path");
                        const playButton = document.getElementById("btn_play_audio_reply_out_p");
                        const downloadButton = document.getElementById("btn_download_audio_reply_out_p");
                        const adddButton = document.getElementById("add_use_this_wakeup_reply_sound");
                        if (filePathInput && showww_reply_output_path) {
                            loading('hide');
                            filePathInput.value = data.file_path || "";
                            showww_reply_output_path.style.display = "flex";
                            playButton.setAttribute("onclick", "playAudio('" + data.file_path + "')");
                            downloadButton.setAttribute("onclick", "downloadFile('" + data.file_path + "')");
                            adddButton.setAttribute("onclick", "use_this_wakeup_reply_sound('" + data.file_path + "')");
                        }
                    } else {
                        loading('hide');
                        showMessagePHP("Lỗi khi tạo file âm thanh: " + (data.message || data.error || "Không rõ lỗi"), 5);
                    }
                } else {
                    loading('hide');
                    showMessagePHP("Không thể tạo âm thanh: " + (data.message || data.error || ("HTTP " + xhr.status)), 5);
                }
            } catch (e) {
                loading('hide');
                showMessagePHP("Lỗi Phản Hồi Từ Server, Vui Lòng Thử Lại: " + e.message, 5);
            }
        }
    };
    xhr.send(ttsParams.toString());
}

//Lựa chọn file âm thanh dùng cho wakeup reply
function use_this_wakeup_reply_sound(filePath) {
    if (!filePath) {
        show_message('Không có dữ liệu file âm thanh');
        return;
    }
    loading('show');
    const encodedFilePath = encodeURIComponent(filePath);
    const url = 'includes/php_ajax/Hotword_pv_ppn.php';
    const xhr = vbotCreateXhr();
    xhr.open("POST", url, true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
    xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    const response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        loadWakeupReply();
                        showMessagePHP(response.message || "Đã sử dụng file âm thanh làm wakeup reply!", 5);
                        loading('hide');
                    } else {
                        loading('hide');
                        show_message(response.message || "Thao tác thất bại!");
                    }
                } catch (err) {
                    loading('hide');
                    show_message("Lỗi xử lý phản hồi server!");
                }
            } else {
                loading('hide');
                show_message(hotwordApiErrorMessage(xhr, "Lỗi kết nối đến server!"));
            }
        }
    };
    xhr.send("use_this_wakeup_reply_sound=1&file_path=" + encodedFilePath);
}

//Cập nhật đường dẫn path web ui vào thẻ input html
function update_webui_link(path_web_ui_html) {
    const inputField = document.getElementById('webui_path');
    if (inputField) {
        inputField.value = path_web_ui_html
        showMessagePHP("Đã cập nhật đường dẫn path Web UI: " + path_web_ui_html)
    } else {
        show_message('Không tìm thấy input có id "webui_path".');
    }
}

//Hiển thị dữ liệu BackList.json
function getBacklistData(dataPath, textareaId, silent) {
    var url = "includes/php_ajax/Show_file_path.php?data_backlist";
    var xhr = vbotCreateXhr();
    xhr.addEventListener("readystatechange", function () {
        if (this.readyState === 4) {
            if (this.status === 200) {
                try {
                    var response = JSON.parse(this.responseText);
                    if (response.success) {
                        var data = response.data;
                        var pathParts = dataPath.split('->');
                        var currentData = data;
                        for (var i = 0; i < pathParts.length; i++) {
                            var part = pathParts[i].trim();
                            if (currentData && typeof currentData === 'object' && part in currentData) {
                                currentData = currentData[part];
                            } else {
                                currentData = { backlist_limit: [] };
                                break;
                            }
                        }
                        var textarea = document.getElementById(textareaId);
                        if (textarea) {
                            textarea.value = JSON.stringify(currentData !== undefined ? currentData : { backlist_limit: [] }, null, 4);
                        } else if (!silent) {
                            show_message("Không tìm thấy thẻ textarea với ID: " + textareaId);
                        }
                        if (!silent) {
                            showMessagePHP("Dữ liệu đã được tải thành công.", 3);
                        }
                    } else if (!silent) {
                        show_message("Có lỗi xảy ra: " + response.message);
                    }
                } catch (e) {
                    if (!silent) {
                        show_message("Có lỗi xảy ra khi xử lý phản hồi từ máy chủ: " + e);
                    }
                }
            } else if (!silent) {
                show_message("Có lỗi xảy ra khi gửi yêu cầu. Mã lỗi: " + this.status);
            }
        }
    });
    xhr.onerror = function () {
        if (!silent) {
            show_message("Lỗi mạng hoặc không thể kết nối với máy chủ.");
        }
    };
    xhr.open("GET", url, true);
    xhr.send();
}

function _autoLoadAiBacklists() {
    if (document.getElementById('groq_ai_backlist_content')) {
        getBacklistData('backlist->groq', 'groq_ai_backlist_content', true);
    }
    if (document.getElementById('gemini_backlist_content')) {
        getBacklistData('backlist->gemini', 'gemini_backlist_content', true);
    }
}
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', _autoLoadAiBacklists);
} else {
    _autoLoadAiBacklists();
}

//Thay đổi giá trị value của BackList.json theo đường dẫn chỉ định 
function changeBacklistValue(path_json, value_type) {
    var url = "includes/php_ajax/Show_file_path.php";
    var params = "delete_data_backlist=1&path=" + encodeURIComponent(path_json) + "&value_type=" + encodeURIComponent(value_type);
    var xhr = vbotCreateXhr();
    xhr.addEventListener("readystatechange", function () {
        if (this.readyState === 4) {
            if (this.status === 200) {
                try {
                    var response = JSON.parse(this.responseText);
                    if (response.success) {
                        showMessagePHP(response.message, 3);
                        if (path_json === "backlist->tts_zalo->backlist_limit") {
                            getBacklistData('backlist->tts_zalo', 'tts_zalo_backlist_content', true);
                        } else if (path_json === "backlist->tts_viettel->backlist_limit") {
                            getBacklistData('backlist->tts_viettel', 'tts_viettel_backlist_content', true);
                        } else if (path_json === "backlist->groq->backlist_limit") {
                            getBacklistData('backlist->groq', 'groq_ai_backlist_content', true);
                        } else if (path_json === "backlist->gemini->backlist_limit") {
                            getBacklistData('backlist->gemini', 'gemini_backlist_content', true);
                        }
                    } else {
                        ;
                        show_message("Có lỗi xảy ra khi cập nhật backlist: " + response.message);
                    }
                } catch (e) {
                    show_message("Lỗi phân tích cú pháp JSON: " + e);
                }
            } else {
                show_message("Có lỗi xảy ra khi gửi yêu cầu. Mã lỗi: " + this.status);
            }
        }
    });
    xhr.onerror = function () {
        show_message("Lỗi mạng hoặc không thể kết nối với máy chủ.");
    };
    xhr.open("POST", url, true);
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
    xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
    xhr.send(params);
}

//Hàm gọi Test LED khi nhấn nút
function get_test_led() {
    let selectEl = document.getElementById("get_test_led_selected");
    if (!selectEl) {
        showMessagePHP('Không tìm thấy thẻ select có id: get_test_led_selected', 3);
        return;
    }
    let value = selectEl.value;
    if (value === "") {
        show_message("Vui Lòng Chọn Hiệu Ứng Để Kiểm Tra");
        return;
    }
    test_led(value);
}

function bluetoothStatusLabel(value) {
    if (value === true) return 'Bật';
    if (value === false) return 'Tắt';
    return 'Không xác định';
}

function selectBluetoothAdapter(adapter) {
    if (!/^hci\d+$/.test(adapter)) {
        show_message('Bluetooth adapter không hợp lệ');
        return;
    }
    var input = document.getElementById('bluetooth_adapter');
    if (!input) {
        show_message('Không tìm thấy input Bluetooth Device');
        return;
    }
    input.value = adapter;
    input.dispatchEvent(new Event('change', { bubbles: true }));
    document.querySelectorAll('#bluetooth_adapter_scanner tbody tr').forEach(function (row) {
        row.classList.toggle('table-success', row.dataset.adapter === adapter);
    });
    showMessagePHP('Đã chọn Bluetooth adapter: ' + adapter, 4);
}

function saveAndRestartBluetoothAdapter() {
    var input = document.getElementById('bluetooth_adapter');
    var adapter = input ? String(input.value || '').trim().toLowerCase() : '';
    if (!/^hci\d+$/.test(adapter)) {
        show_message('Bluetooth adapter không hợp lệ. Hãy quét và chọn lại adapter.');
        return;
    }

    loading('show');
    var xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Save_Bluetooth_Adapter.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onload = function () {
        loading('hide');
        var data;
        try {
            data = JSON.parse(xhr.responseText);
        } catch (error) {
            show_message('Máy chủ trả về dữ liệu không hợp lệ khi lưu Bluetooth adapter.');
            return;
        }
        if (xhr.status < 200 || xhr.status >= 300 || !data.success) {
            show_message(data.message || 'Không thể lưu Bluetooth adapter.');
            return;
        }
        showMessagePHP(data.message || ('Đã lưu Bluetooth adapter ' + adapter + '.'), 4);
        command_php('restart_vbot_bluetooth_agent');
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Không thể kết nối máy chủ để lưu Bluetooth adapter.');
    };
    xhr.send('adapter=' + encodeURIComponent(adapter));
}

function scan_bluetooth_adapters() {
    loading('show');
    var xhr = vbotCreateXhr();
    xhr.open('GET', 'includes/php_ajax/Scanner.php?scan_bluetooth_adapters=1', true);
    xhr.responseType = 'json';
    xhr.onload = function () {
        loading('hide');
        var data = xhr.response;
        if (xhr.status < 200 || xhr.status >= 300 || !data) {
            show_message('Không thể quét Bluetooth adapter: ' + (data && data.message ? data.message : xhr.statusText));
            return;
        }
        var container = document.getElementById('bluetooth_adapter_scanner');
        if (!container) return;
        container.replaceChildren();
        if (!data.success || !Array.isArray(data.devices) || data.devices.length === 0) {
            var emptyAlert = document.createElement('div');
            emptyAlert.className = 'alert alert-warning';
            emptyAlert.textContent = data.message || 'Không tìm thấy Bluetooth adapter nào';
            container.appendChild(emptyAlert);
            return;
        }

        var table = document.createElement('table');
        table.className = 'table table-bordered border-primary align-middle';
        var thead = document.createElement('thead');
        var header = document.createElement('tr');
        ['Device', 'Tên Controller', 'Địa Chỉ MAC', 'Nguồn', 'Pairable', 'Discoverable', 'Hành Động'].forEach(function (title) {
            var th = document.createElement('th');
            th.className = 'text-center';
            th.textContent = title;
            header.appendChild(th);
        });
        thead.appendChild(header);
        table.appendChild(thead);
        var tbody = document.createElement('tbody');
        var selected = (document.getElementById('bluetooth_adapter') || {}).value || '';
        data.devices.forEach(function (device) {
            var adapter = String(device.adapter || '');
            if (!/^hci\d+$/.test(adapter)) return;
            var row = document.createElement('tr');
            row.dataset.adapter = adapter;
            if (adapter === selected) row.className = 'table-success';
            [
                adapter,
                String(device.name || ''),
                String(device.address || ''),
                bluetoothStatusLabel(device.powered),
                bluetoothStatusLabel(device.pairable),
                bluetoothStatusLabel(device.discoverable)
            ].forEach(function (value) {
                var td = document.createElement('td');
                td.textContent = value;
                td.className = 'text-center';
                row.appendChild(td);
            });
            var action = document.createElement('td');
            action.className = 'text-center';
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'btn btn-primary rounded-pill';
            button.textContent = 'Chọn';
            button.addEventListener('click', function () { selectBluetoothAdapter(adapter); });
            action.appendChild(button);
            row.appendChild(action);
            tbody.appendChild(row);
        });
        table.appendChild(tbody);
        container.appendChild(table);
        showMessagePHP(data.message, 4);
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Yêu cầu quét Bluetooth adapter thất bại');
    };
    xhr.send();
}

//scan mic hoặc audio out
function scan_audio_devices(device_name) {
    loading("show");
    var xhr = vbotCreateXhr();
    var url = 'includes/php_ajax/Scanner.php?' + device_name;
    xhr.open('GET', url, true);
    xhr.responseType = 'json';
    xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
            loading("hide");
            var data = xhr.response;
            if (data && data.success) {
                if (device_name === "scan_mic") {
                    var container = document.getElementById('mic_scanner');
                    var tableHTML = '<table class="table table-bordered border-primary">';
                    tableHTML += '<thead><tr><th colspan="3" style="text-align: center; vertical-align: middle;"><font color=green>' + vbotEscapeHtml(data.message || '') + '</font></th></tr><tr><th style="text-align: center; vertical-align: middle;">ID Mic</th><th style="text-align: center; vertical-align: middle;">Tên Thiết Bị</th><th style="text-align: center; vertical-align: middle;">Hành Động</th></tr></thead>';
                    tableHTML += '<tbody>';
                    data.devices.forEach(function (device) {
                        var micId = Number.parseInt(device.ID, 10);
                        if (!Number.isFinite(micId)) return;
                        tableHTML += '<tr><td style="text-align: center; vertical-align: middle;">' + micId + '</td><td style="vertical-align: middle;">' + vbotEscapeHtml(device.Tên || '') + '</td><td style="text-align: center; vertical-align: middle;"><button type="button" class="btn btn-primary rounded-pill" onclick="selectDevice_MIC(' + micId + ')">Chọn</button></td></tr>';
                    });
                    tableHTML += '</tbody></table>';
                    if (container) {
                        showMessagePHP(data.message, 4);
                        container.innerHTML = tableHTML;
                    } else {
                        show_message('Không tìm thấy thẻ div với id: ' + container);
                    }
                }
                //Hiển thị thông tin khi scan_alsamixer 
                else if (device_name === "scan_alsamixer") {
                    var container = document.getElementById('alsamixer_scan');
                    var tableHTML = '<table class="table table-bordered border-primary">';
                    tableHTML += '<thead><tr><th colspan="6" style="text-align: center; vertical-align: middle;"><font color=green>' + vbotEscapeHtml(data.message || '') + '</font></th></tr><tr><th style="text-align: center; vertical-align: middle;">ID Speaker</th><th style="text-align: center; vertical-align: middle;">Tên Thiết Bị</th><th style="text-align: center; vertical-align: middle;">Khả Năng</th><th style="text-align: center; vertical-align: middle;">Kênh Phát</th><th style="text-align: center; vertical-align: middle;">Thông Số</th><th style="text-align: center; vertical-align: middle;">Hành Động</th></tr></thead>';
                    tableHTML += '<tbody>';
                    data.devices.forEach(function (device) {
                        var encodedDeviceName = vbotEncodeInlineValue(device.name || '');
                        var mixerValues = Array.isArray(device.values)
                            ? device.values.map(value => vbotEscapeHtml((value.channel || '') + ' ' + (value.details || ''))).join('<br>')
                            : '';
                        tableHTML += '<tr><td style="text-align: center; vertical-align: middle;">' + vbotEscapeHtml(device.id || '') + '</td><td style="vertical-align: middle;">' + vbotEscapeHtml(device.name || '') + '</td><td style="vertical-align: middle;">' + vbotEscapeHtml(device.capabilities || '') + '</td><td style="vertical-align: middle;">' + vbotEscapeHtml(device.playback_channels || '') + '</td><td style="vertical-align: middle;">' + mixerValues + '</td><td style="text-align: center; vertical-align: middle;"><button type="button" class="btn btn-primary rounded-pill" onclick="selectDevice_Alsamixer(decodeURIComponent(\'' + encodedDeviceName + '\'))">Chọn</button></td></tr>';
                    });
                    tableHTML += '</tbody></table>';
                    if (container) {
                        showMessagePHP(data.message, 4);
                        container.innerHTML = tableHTML;
                    } else {
                        show_message('Không tìm thấy thẻ div với id: ' + container);
                    }
                }
            } else if (data) {
                show_message('Lỗi: ' + data.message);
            } else {
                show_message('Lỗi không xác định. Vui lòng thử lại sau.');
            }
        } else {
            loading("hide");
            show_message('Lỗi: ' + xhr.statusText);
        }
    };
    xhr.onerror = function () {
        loading("hide");
        show_message('Yêu cầu thất bại. Vui lòng kiểm tra kết nối mạng.');
    };
    xhr.send();
}

//Check key picovoice
function test_key_Picovoice() {
    loading("show");
    var token = document.getElementById('hotword_engine_key').value;
    var lang = document.getElementById('select_hotword_lang').value;
    var xhr = vbotCreateXhr();
    var url = 'includes/php_ajax/Check_Connection.php?check_key_picovoice&key='
        + encodeURIComponent(token) + '&lang=' + encodeURIComponent(lang);
    xhr.open('GET', url);
    xhr.responseType = 'json';
    xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
            loading("hide");
            var data = xhr.response;
            if (data.success) {
                show_message('<font color=green><center>' + data.message + '</center><br/>- Ngôn ngữ kiểm tra: <b>' + data.language_name + '</b><br/>- File Hotword kiểm tra ngẫu nhiên trong thư mục ' + data.lang + ': <b>' + data.hotword_random_test + '</b><br/>- File thư viện Procupine: <b>' + data.model_file_path + '</b></font>');
            } else {
                show_message('<font color=red><center>Lỗi</center> ' + data.message + '</font>');
            }
        } else {
            loading("hide");
            show_message('Lỗi: ' + xhr.statusText);
        }
    };
    xhr.onerror = function () {
        loading("hide");
        show_message('Yêu cầu thất bại');
    };
    xhr.send();
}

//Hiển thị các bài hát trong thư mục Local
function list_audio_show_path(id_path_music) {
    var xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Show_file_path.php?' + encodeURIComponent(id_path_music), true);
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4 && xhr.status === 200) {
            var data = JSON.parse(xhr.responseText);
            if (id_path_music === "scan_Music_Local") {
                var tableBody = document.getElementById('show_mp3_music_local').getElementsByTagName('tbody')[0];
                tableBody.innerHTML = '';
                var tableHead = document.querySelector('#show_mp3_music_local thead');
                tableHead.innerHTML =
                    '<tr>' +
                    '<th colspan="3"><center>Danh Sách Bài Hát Có Trong Thư Mục Music_Local</center></th>' +
                    '</tr>' +
                    '<tr>' +
                    '<th><center>STT</center></th>' +
                    '<th><center>Tên File</center></th>' +
                    '<th><center>Hành Động</center></th>' +
                    '</tr>';
                data.forEach(function (file, index) {
                    var fileName = getFileNameFromPath(file);
                    var safeFileName = vbotEscapeHtml(fileName || '');
                    var rowContent =
                        '<tr>' +
                        '<td style="text-align: center; vertical-align: middle;"><center>' + (index + 1) + '</center></td>' +
                        '<td><input readonly class="form-control border-primary" type="text" name="file_name_music_local' + index + '" value="' + safeFileName + '"></td>' +
                        '<td style="text-align: center; vertical-align: middle;"><center>' +
                        '<button type="button" class="btn btn-danger" title="Xóa file: ' + safeFileName + '" onclick="' + vbotInlineHandler('deleteFile', [file, 'scan_Music_Local']) + '"><i class="bi bi-trash"></i></button>' +
                        ' <button type="button" class="btn btn-success" title="Tải Xuống file: ' + safeFileName + '" onclick="' + vbotInlineHandler('downloadFile', [file]) + '"><i class="bi bi-download"></i></button>' +
                        '</center></td>' +
                        '</tr>';
                    tableBody.insertAdjacentHTML('beforeend', rowContent);
                });
            } else if (id_path_music === "scan_Audio_Startup") {
                var tableBody = document.getElementById('show_mp3_sound_welcome').getElementsByTagName('tbody')[0];
                tableBody.innerHTML = '';
                var tableHead = document.querySelector('#show_mp3_sound_welcome thead');
                tableHead.innerHTML =
                    '<tr>' +
                    '<th colspan="3"><center>Danh Sách Âm Thanh Có Trong Thư Mục Welcome</center></th>' +
                    '</tr>' +
                    '<tr>' +
                    '<th><center>STT</center></th>' +
                    '<th><center>Tên File</center></th>' +
                    '<th><center>Hành Động</center></th>' +
                    '</tr>';
                data.forEach(function (file, index) {
                    var fileName = getFileNameFromPath(file);
                    var safeFileName = vbotEscapeHtml(fileName || '');
                    var rowContent =
                        '<tr>' +
                        '<td style="text-align: center; vertical-align: middle;"><center>' + (index + 1) + '</center></td>' +
                        '<td><input readonly class="form-control border-primary" type="text" name="file_name_music_local' + index + '" value="' + safeFileName + '"></td>' +
                        '<td style="text-align: center; vertical-align: middle;"><center>' +
                        '<button type="button" class="btn btn-danger" title="Xóa file: ' + safeFileName + '" onclick="' + vbotInlineHandler('deleteFile', [file, 'scan_Audio_Startup']) + '"><i class="bi bi-trash"></i></button>' +
                        ' <button type="button" class="btn btn-success" title="Tải Xuống file: ' + safeFileName + '" onclick="' + vbotInlineHandler('downloadFile', [file]) + '"><i class="bi bi-download"></i></button>' +
                        '</center></td>' +
                        '</tr>';
                    tableBody.insertAdjacentHTML('beforeend', rowContent);
                });
            }
        }
    };
    xhr.send();
}

//Kiểm tra Kết Nối SSH
function checkSSHConnection(sshHost) {
    loading("show");
    var sshPort = document.getElementById('ssh_port').value;
    var sshUser = document.getElementById('ssh_username').value;
    var sshPass = document.getElementById('ssh_password').value;
    var xhr = vbotCreateXhr();
    var url = 'includes/php_ajax/Check_Connection.php?check_ssh' +
        '&host=' + encodeURIComponent(sshHost) +
        '&port=' + encodeURIComponent(sshPort) +
        '&user=' + encodeURIComponent(sshUser) +
        '&pass=' + encodeURIComponent(sshPass);
    xhr.open('GET', url, true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onreadystatechange = function () {
        if (xhr.readyState === 4) {
            loading("hide");
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    if (response.success) {
                        show_message(response.message);
                    } else {
                        show_message("Lỗi: " + response.message);
                    }
                } catch (e) {
                    show_message("Lỗi phân tích cú pháp phản hồi: " + e.message);
                }
            } else {
                show_message("Lỗi kết nối: trạng thái HTTP " + xhr.status);
            }
        }
    };
    xhr.send();
}

//Kiểm tra kết nối Home Assistant
function CheckConnectionHomeAssistant(inputId) {
    loading("show");
    var url_hasss = document.getElementById(inputId).value;
    var xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Check_Connection.php', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onreadystatechange = function () {
        if (xhr.readyState === XMLHttpRequest.DONE) {
            loading("hide");
            if (xhr.status === 200) {
                var response = JSON.parse(xhr.responseText);
                if (response.success) {
                    show_message('<center><font color=green><b>' + response.message + '</b></font></center><br/><b>- Tên Nhà:</b> ' + response.response.location_name +
                        '<br/><b>- Kinh độ:</b> ' + response.response.longitude + '<br/><b>- Vĩ độ:</b> ' + response.response.latitude + '<br/><b>- Múi giờ:</b> ' + response.response.time_zone +
                        '<br/><b>- Quốc gia:</b> ' + response.response.country + '<br/><b>- Ngôn ngữ:</b> ' + response.response.language +
                        '<br/><b>- Phiên bản Home Assistant:</b> ' + response.response.version + '<br/><b>- Trạng thái hoạt động:</b> ' + response.response.state +
                        '<br/><b>- URL nội bộ:</b> <a href="' + response.response.internal_url + '" target="_blank">' + response.response.internal_url + '</a><br/><b>- URL bên ngoài:</b> <a href="' + response.response.external_url + '" target="_blank">' + response.response.external_url + '</a>');
                } else {
                    show_message('<center><font color=red><b>Thất bại</b></font></center><br/>' + response.message)
                }
            } else {
                show_message('<center><font color=red><b>Thất bại</b></font></center><br/>' + xhr.statusText)
            }
        }
    };
    xhr.send('check_hass=1&url_hass=' + encodeURIComponent(url_hasss));
}

//Tải lên file hotword Snowboy
function hotwordApiErrorMessage(xhr, fallbackMessage) {
    try {
        const response = JSON.parse(xhr.responseText);
        if (Array.isArray(response.messages)) {
            return response.messages.map(m => vbotEscapeHtml(String(m || ''))).join('<br/>');
        }
        return vbotEscapeHtml(String(response.message || response.error || fallbackMessage));
    } catch (error) {
        return vbotEscapeHtml(String(fallbackMessage));
    }
}

function uploadFilesHotwordSnowboy() {
    const formData = new FormData();
    const files = document.getElementById('upload_files_hotword_snowboy').files;
    const lang = 'snowboy'
    if (files.length === 0) {
        show_message('Vui lòng chọn ít nhất một file để tải lên.');
        return;
    }
    for (let i = 0; i < files.length; i++) {
        formData.append('upload_files_hotword_snowboy[]', files[i]);
    }
    formData.append('action_hotword_snowboy', 'upload_files_hotword_snowboy');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onload = function () {
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                let messages = [];
                if (response.status === 'success') {
                    messages.push(response.messages + '<br/>');
                } else {
                    messages.push('Trạng thái phản hồi không mong đợi: ' + response.status);
                }
                loadConfigHotword(lang)
                show_message(messages.join('<br/>'));
            } catch (e) {
                show_message('Không thể phân tích phản hồi json: ' + e.message);
            }
        } else {
            show_message(hotwordApiErrorMessage(xhr, "Tải file lên thất bại"));
        }
    };
    xhr.send(formData);
}

function uploadFilesHotwordMicroWakeWord() {
    const formData = new FormData();
    const input = document.getElementById('upload_files_hotword_microwakeword');
    const files = input ? input.files : [];
    if (files.length === 0) {
        show_message('Vui lòng chọn ít nhất một file .tflite để tải lên.');
        return;
    }
    for (let i = 0; i < files.length; i++) {
        formData.append('upload_files_hotword_microwakeword[]', files[i]);
    }
    formData.append('action_hotword_microwakeword', 'upload_files_hotword_microwakeword');
    loading('show');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onload = function () {
        loading('hide');
        if (input) {
            input.value = '';
        }
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                const msg = Array.isArray(response.messages)
                    ? response.messages.map(m => vbotEscapeHtml(String(m || ''))).join('<br/>')
                    : vbotEscapeHtml(String(response.message || ''));
                loadConfigHotword('microwakeword');
                show_message(msg || 'Đã tải lên thành công.');
            } catch (e) {
                show_message('Không thể phân tích phản hồi json: ' + vbotEscapeHtml(e.message));
            }
        } else {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response && Number(response.uploaded_count) > 0) {
                    loadConfigHotword('microwakeword');
                }
            } catch (e) {}
            show_message(hotwordApiErrorMessage(xhr, "Tải file microWakeWord thất bại"));
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Lỗi kết nối khi tải lên file microWakeWord.');
    };
    xhr.send(formData);
}

//Tải lên file ppv và pv dùng cho Picovoice/Procupine
function uploadFilesHotwordPPNandPV() {
    const formData = new FormData();
    const files = document.getElementById('upload_files_ppn_pv').files;
    const lang = document.getElementById('lang_hotword_get').value;
    if (files.length === 0) {
        show_message('Vui lòng chọn ít nhất một file để tải lên.');
        return;
    }
    for (let i = 0; i < files.length; i++) {
        formData.append('upload_files_ppn_pv[]', files[i]);
    }
    formData.append('lang_hotword_get', lang);
    formData.append('action_ppn_pv', 'upload_files_ppn_pv');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php');
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onload = function () {
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                let messages = [];
                if (response.status === 'success') {
                    messages.push(response.messages + '<br/>');
                } else {
                    messages.push('Trạng thái phản hồi không mong đợi: ' + response.status);
                }
                loadConfigHotword(lang)
                show_message(messages.join('<br/>'));
            } catch (e) {
                show_message('Không thể phân tích phản hồi json: ' + e.message);
            }
        } else {
            show_message(hotwordApiErrorMessage(xhr, "Tải file lên thất bại"));
        }
    };
    xhr.send(formData);
}

//Cập nhật các file trong eng và vi để Làm mới lại cấu hình Hotword trong Config.json, 
function reload_hotword_config(langg = "No") {
    if (!confirm("Bạn có chắc chắn muốn cập nhật mới dữ liệu")) {
        return;
    }
    var xhr = vbotCreateXhr();
    var requestBody = "";
    if (langg === "No") {
        xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php');
        requestBody = "reload_hotword_config=1";
        xhr.onload = function () {
            if (xhr.status === 200) {
                var response = JSON.parse(xhr.responseText);
                if (response.status === 'success') {
                    show_message("<center>" + response.message + "</center>");
                } else {
                    show_message("<center>" + response.message + "</center>");
                }
                var element_data_lang_shows = document.getElementById('data_lang_shows');
                if (element_data_lang_shows) {
                    var value_lang = element_data_lang_shows.getAttribute('value');
                    if (value_lang === "vi") {
                        loadConfigHotword("vi");
                    } else if (value_lang === "eng") {
                        loadConfigHotword("eng");
                    }
                }
            } else {
                show_message("<center>" + hotwordApiErrorMessage(xhr, "Có lỗi xảy ra khi ghi mới dữ liệu Hotword tiếng anh và tiếng việt") + "</center>");
            }
        };
    } else if (langg === 'snowboy') {
        xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php');
        requestBody = "reload_hotword_config_snowboy=1";
        xhr.onload = function () {
            if (xhr.status === 200) {
                var response = JSON.parse(xhr.responseText);
                if (response.status === 'success') {
                    show_message("<center>" + response.message + "</center>");
                } else {
                    show_message("<center>" + response.message + "</center>");
                }
                loadConfigHotword("snowboy");
            } else {
                show_message("<center>" + hotwordApiErrorMessage(xhr, "Có lỗi xảy ra khi ghi mới dữ liệu Hotword Snowboy") + "</center>");
            }
        };
    } else if (langg === 'microwakeword') {
        xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php');
        requestBody = "reload_hotword_config_microwakeword=1";
        xhr.onload = function () {
            if (xhr.status === 200) {
                try {
                    var response = JSON.parse(xhr.responseText);
                    show_message("<center>" + vbotEscapeHtml(String(response.message || "Đã cập nhật microWakeWord")) + "</center>");
                    loadConfigHotword("microwakeword");
                } catch (e) {
                    show_message("<center>Không thể phân tích phản hồi JSON khi quét microWakeWord.</center>");
                }
            } else {
                show_message("<center>" + hotwordApiErrorMessage(xhr, "Có lỗi xảy ra khi ghi mới dữ liệu microWakeWord") + "</center>");
            }
        };
        xhr.onerror = function () {
            show_message("<center>Lỗi kết nối khi quét danh sách microWakeWord.</center>");
        };
    } else if (langg === 'wakeup_reply') {
        xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php');
        requestBody = "reload_wakeup_reply=1";
        xhr.onload = function () {
            if (xhr.status === 200) {
                var response = JSON.parse(xhr.responseText);
                if (response.status === 'success') {
                    show_message("<center>" + response.message + "</center>");
                } else {
                    show_message("<center>" + response.message + "</center>");
                }
                loadWakeupReply();
            } else {
                show_message("<center>" + hotwordApiErrorMessage(xhr, "Có lỗi xảy ra khi ghi mới dữ liệu Câu Phản Hồi Wakeup Reply") + "</center>");
            }
        };
    }
    xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded; charset=UTF-8");
    xhr.setRequestHeader("X-CSRF-Token", window.VBOT_CSRF_TOKEN || "");
    xhr.send(requestBody);
}

//Tải Lên File âm thanh wakeup_reply
function uploadFilesWakeUP_Reply() {
    const input = document.getElementById('upload_files_wakeup_reply');
    const files = input.files;
    if (files.length === 0) {
        show_message('Vui lòng chọn ít nhất một file âm thanh .mp3 để tải lên.');
        return;
    }
    const formData = new FormData();
    for (let i = 0; i < files.length; i++) {
        formData.append('upload_files_wakeup_reply[]', files[i]);
    }
    formData.append('wakeup_reply_upload', 'upload_files_wakeup_reply');
    const xhr = vbotCreateXhr();
    xhr.open('POST', 'includes/php_ajax/Hotword_pv_ppn.php', true);
    xhr.setRequestHeader('X-CSRF-Token', window.VBOT_CSRF_TOKEN || '');
    xhr.onload = function () {
        if (xhr.status === 200) {
            try {
                const res = JSON.parse(xhr.responseText);
                let messageHtml = "";
                if (Array.isArray(res.messages)) {
                    messageHtml = res.messages.join("\n");
                } else if (res.message) {
                    messageHtml = res.message;
                }
                show_message(messageHtml);
                input.value = '';
                loadWakeupReply();
            } catch (e) {
                show_message('Lỗi khi phân tích phản hồi từ máy chủ.');
            }
        } else {
            show_message(hotwordApiErrorMessage(xhr, 'Lỗi khi gửi yêu cầu tải lên.'));
        }
    };
    xhr.send(formData);
}

//Hiển thị list danh sách câu phản hồi
function loadWakeupReply(pathVBot_PY) {
    const xhr = vbotCreateXhr();
    xhr.open('GET', 'includes/php_ajax/Hotword_pv_ppn.php?get_wakeup_reply', true);
    xhr.onload = function () {
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    //showMessagePHP('Lấy Dữ Liệu Câu Phản Hồi Thành Công');
                    const data = response.config;
                    const container = document.getElementById('displayResults_wakeup_reply');
                    if (!data || !Array.isArray(data) || data.length === 0) {
                        container.innerHTML = '<div class="alert alert-warning text-center mt-3 text-danger">Dữ liệu Rỗng, Không có dữ liệu câu phản hồi nào</div>';
                        return;
                    }
                    let html =
                        '<br/><table class="table table-bordered border-primary">' +
                        '<thead>' +
                        '<tr>' +
                        '<th class="text-danger" style="text-align: center;" colspan="4">Cài Đặt Câu Phản Hồi</th>' +
                        '</tr>' +
                        '<tr>' +
                        '<th style="text-align: center;">STT</th>' +
                        '<th style="text-align: center;">Kích Hoạt</th>' +
                        '<th style="text-align: center;">Đường Dẫn File</th>' +
                        '<th style="text-align: center;">Hành Động</th>' +
                        '</tr>' +
                        '</thead>' +
                        '<tbody>';
                    data.forEach((item, index) => {
                        const safeFileName = vbotEscapeHtml(item.file_name || '');
                        const wakeupFilePath = String(pathVBot_PY || '') + String(item.file_name || '');
                        html +=
                            '<tr>' +
                            '<td style="text-align: center;">' + (index + 1) + '</td>' +
                            '<td style="text-align: center;"><div class="form-switch">' +
                            '<input class="form-check-input border-success" type="checkbox" name="save_wakeup_reply_active_' + index + '" ' + (item.active ? 'checked' : '') + '>' +
                            '</div></td>' +
                            '<td>' +
                            '<input readonly class="form-control border-danger" type="text" name="save_wakeup_reply_file_name_' + index + '" value="' + safeFileName + '">' +
                            '</td>' +
                            '<td style="text-align: center;">' +
                            '<button type="button" title="Nghe thử: ' + safeFileName + '" class="btn btn-primary" onclick="' + vbotInlineHandler('playAudio', [wakeupFilePath]) + '"><i class="bi bi-play-circle"></i></button><button type="button" class="btn btn-outline-danger" onclick="stopAudio()" title="D&#7915;ng nghe th&#7917;" aria-label="D&#7915;ng nghe th&#7917;"><i class="bi bi-stop-circle"></i></button> ' +
                            ' <button type="button" class="btn btn-success" onclick="' + vbotInlineHandler('downloadFile', [wakeupFilePath]) + '" title="Tải Xuống File: ' + safeFileName + '"><i class="bi bi-download"></i></button> ' +
                            ' <button type="button" class="btn btn-danger" title="Xóa file: ' + safeFileName + '" onclick="' + vbotInlineHandler('deleteFile', [wakeupFilePath, 'wakeup_reply']) + '"><i class="bi bi-trash"></i></button>' +
                            '</td>' +
                            '</tr>';
                    });
                    html +=
                        '<tr><td colspan="4"><center><button class="btn btn-success rounded-pill" type="submit" name="save_config_wakeup_reply" title="Lưu cài đặt câu phản hồi">Lưu Cài Đặt Câu Phản Hồi</button></center></td></tr>' +
                        '</tbody></table>';
                    container.innerHTML = html;
                } else {
                    show_message('Không thành công: ' + response.message);
                }
            } catch (err) {
                show_message('Lỗi khi phân tích JSON: ' + err);
            }
        } else {
            show_message('Lỗi HTTP: ' + xhr.status);
        }
    };
    xhr.onerror = function () {
        show_message('Lỗi khi gửi yêu cầu.');
    };
    xhr.send();
}

//Hiển thị list hotword khi được scan
function loadConfigHotword(lang) {
    const xhr = vbotCreateXhr();
    xhr.open('GET', 'includes/php_ajax/Hotword_pv_ppn.php?hotword&lang=' + encodeURIComponent(lang), true);
    xhr.onload = function () {
        if (xhr.status === 200) {
            try {
                const data = JSON.parse(xhr.responseText);
                if (lang === "vi" || lang === "eng") {
                    displayResults_Hotword_dataa(data);
                } else if (lang === "snowboy") {
                    displayResults_Hotword_Snowboy(data);
                } else if (lang === "microwakeword") {
                    displayResults_Hotword_MicroWakeWord(data);
                }
            } catch (e) {
                show_message('Lỗi đọc dữ liệu danh sách Hotword: ' + vbotEscapeHtml(e.message));
            }
        } else {
            show_message(hotwordApiErrorMessage(xhr, 'Không thể tải danh sách Hotword (HTTP ' + xhr.status + ')'));
        }
    };
    xhr.onerror = function () {
        show_message('Lỗi kết nối khi tải danh sách Hotword.');
    };
    xhr.send();
}

//Đọc nội dung các file yaml MQTT
function read_YAML_file_path(fileName) {
    loading('show');
    var xhr = vbotCreateXhr();
    xhr.open('GET', 'includes/php_ajax/Show_file_path.php?yaml=' + fileName, true);
    xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
            loading('hide');
            var codeElement = document.getElementById('code_config');
            codeElement.textContent = xhr.responseText.trim();
            codeElement.className = 'language-yaml';
            if (window.Prism && typeof window.Prism.highlightElement === 'function') {
                window.Prism.highlightElement(codeElement);
            }
            showMessagePHP("Lấy Dữ Liệu: " + fileName + " thành công", 3)
            document.getElementById('name_file_showzz').textContent = "Tên File: " + fileName.split('/').pop();
            $('#myModal_Config').modal('show');
        } else {
            loading('hide');
            show_message('Thất bại, Mã lỗi:' + xhr.status)
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Lỗi xảy ra, Truy vấn thất bại')
    };
    xhr.send();
}

//Kiểm tra kết nối MQTT
function checkMQTTConnection() {
    loading('show');
    var host = document.getElementById('mqtt_host').value;
    var port = document.getElementById('mqtt_port').value;
    var user = document.getElementById('mqtt_username').value;
    var pass = document.getElementById('mqtt_password').value;
    var url = 'includes/php_ajax/Check_Connection.php?check_mqtt'
        + '&host=' + encodeURIComponent(host)
        + '&port=' + encodeURIComponent(port)
        + '&user=' + encodeURIComponent(user)
        + '&pass=' + encodeURIComponent(pass);
    var xhr = vbotCreateXhr();
    xhr.open('GET', url, true);
    xhr.onload = function () {
        if (xhr.status >= 200 && xhr.status < 300) {
            loading('hide');
            try {
                var response = JSON.parse(xhr.responseText);
                show_message(response.message)
            } catch (e) {
                show_message('Lỗi khi phân tích cú pháp JSON: ' + e)
            }
        } else {
            loading('hide');
            show_message('Yêu cầu thất bại. Mã lỗi: ' + xhr.status)
        }
    };
    xhr.onerror = function () {
        loading('hide');
        show_message('Yêu cầu bị lỗi.')
    };
    xhr.send();
}

//Hiển thị select khi nhấn icon lits đài radio
function showRadioSelect(index, path_file) {
  const select = document.getElementById('radio_select_' + index);
  if (select.options.length > 0) {
    select.style.display = 'block';
    select.focus();
    return;
  }
  vbotFetchWithTimeout('includes/php_ajax/Show_file_path.php?read_file_path&file='+path_file+'/includes/other_data/lits_newspaper_radio.json')
    .then(response => response.json())
    .then(json => {
      if (!json.success || !json.data || !Array.isArray(json.data.radio)) {
		show_message("Không thể đọc danh sách Đài, Radio");
        return;
      }
      const radioOptions = json.data.radio;
      select.innerHTML = "";
      const defaultOption = document.createElement('option');
      defaultOption.value = '';
      defaultOption.textContent = '-- Chọn Đài, Radio --';
      select.appendChild(defaultOption);
      radioOptions.forEach(radio => {
        const option = document.createElement('option');
        option.value = radio.link;
        option.textContent = radio.name;
        option.dataset.name = radio.name;
        select.appendChild(option);
      });
      select.style.display = 'block';
      select.focus();
    })
    .catch(error => {
	  show_message("Lỗi khi tải danh sách Đài, Radio: "+error);
    });
}

//Khi chọn option, update gán giá trị vào input link và name của input đài radio
function updateRadioLinkName(index, select) {
  const inputLink = document.getElementById('radio_link_' + index);
  const inputName = document.getElementById('radio_name_' + index);
  const selectedOption = select.options[select.selectedIndex];
  if (!selectedOption) return;
  inputLink.value = selectedOption.value;
  inputName.value = selectedOption.dataset.name || '';
  select.style.display = 'none';
}

//Hiển thị select khi nhấn icon lits báo, tin tức
function showNewsPaperSelect(index, path_file) {
  const select = document.getElementById('newspaper_select_' + index);
  if (select.options.length > 0) {
    select.style.display = 'block';
    select.focus();
    return;
  }
  vbotFetchWithTimeout('includes/php_ajax/Show_file_path.php?read_file_path&file='+path_file+'/includes/other_data/lits_newspaper_radio.json')
    .then(response => response.json())
    .then(json => {
      if (!json.success || !json.data || !Array.isArray(json.data.newspaper)) {
		show_message("Không thể đọc danh sách Báo, Tin Tức");
        return;
      }
      const newspaperOptions = json.data.newspaper;
      select.innerHTML = "";
      const defaultOption = document.createElement('option');
      defaultOption.value = '';
      defaultOption.textContent = '-- Chọn Nguồn Báo, Tin Tức --';
      select.appendChild(defaultOption);
      newspaperOptions.forEach(newspaper => {
        const option = document.createElement('option');
        option.value = newspaper.link;
        option.textContent = newspaper.name;
        option.dataset.name = newspaper.name;
        select.appendChild(option);
      });
      select.style.display = 'block';
      select.focus();
    })
    .catch(error => {
	  show_message("Lỗi khi tải danh sách Báo, Tin Tức: "+error);
    });
}

//Khi chọn option, update gán giá trị vào input link và name của input báo, tin tức
function updateNewsPaperLinkName(index, select) {
  const inputLink = document.getElementById('newspaper_link_' + index);
  const inputName = document.getElementById('newspaper_name_' + index);
  const selectedOption = select.options[select.selectedIndex];
  if (!selectedOption) return;
  inputLink.value = selectedOption.value;
  inputName.value = selectedOption.dataset.name || '';
  select.style.display = 'none';
}

// Fill the form only; the normal configuration save handles persistence.
document.addEventListener('DOMContentLoaded', () => {
    const source = document.getElementById('hass_processing_source');
    const ws = document.getElementById('hass_realtime_state_ws');
    if (!source || !ws) return;
    let manual = ws.checked;
    const panel = document.getElementById('assist_settings');
    const status = document.getElementById('assist_status');
    const test = document.getElementById('assist_test');
    let chat = '';
    const keep = document.createElement('input'), reset = document.createElement('button');
    keep.type='checkbox';
    reset.type='button';
    reset.className='btn btn-outline-secondary btn-sm ms-2';
    reset.textContent='Hội thoại mới';
    const label=document.createElement('label');
    label.className='ms-2';
    label.append(keep,' Giữ hội thoại trong 60 giây');
    test?.after(label,reset);
    reset.onclick=keep.onchange=()=>{chat='';reset.disabled=true;};
    reset.disabled=true;
    const text = document.getElementById('assist_text');
    const reply = document.getElementById('assist_reply');
    let timer, busy=false;
    async function requestAssist(fields) {
        const csrf_token=window.VBOT_CSRF_TOKEN || '';
        const controller=new AbortController();
        const deadline=setTimeout(()=>controller.abort(),22000);
        try {
        const res=await fetch('includes/php_ajax/Assist.php',{method:'POST',signal:controller.signal,
            headers:{'X-CSRF-Token':csrf_token},body:new URLSearchParams({csrf_token,...fields})});
        const data=await res.json();
        if(!data.success) throw new Error(data.message);
        return data.data;
        } finally {clearTimeout(deadline);}
    }
    const agents=document.getElementById('assist_agents');
    const choices=document.getElementById('assist_choices');
    const agentId=document.getElementById('assist_agent_id');
    const agentStatus=document.getElementById('assist_agents_status');
    choices?.addEventListener('change',()=>{
        agentId.value=choices.value;
        agentId.dispatchEvent(new Event('change',{bubbles:true}));
    });
    agentId?.addEventListener('input',()=>{if(choices) choices.value=agentId.value;});
    agents?.addEventListener('click',async ()=>{
        agents.disabled=true;
        choices.hidden=true;
        loading('show');
        try {
            const data=await requestAssist({agents:'1'});
            choices.replaceChildren(new Option('Tác nhân mặc định',''));
            for(const a of data.agents) choices.add(new Option(a.name+' ('+a.id+')',a.id));
            choices.value=agentId.value;
            choices.hidden=false;
            agentStatus.textContent='Đã tìm thấy '+data.agents.length+' tác nhân.';
        } catch(e){agentStatus.textContent=e.message;}
        finally {agents.disabled=false;loading('hide');}
    });
    async function monitor(){
        clearTimeout(timer);
        if (busy || document.hidden || panel.hidden || !panel.getClientRects().length) return;
        busy=true;
        try {
            const data=await requestAssist({});
            status.textContent='WebSocket · '+(data.connected?'Đã kết nối':data.enabled?'Chưa kết nối':'Đang tắt')+
                (data.assist?.latency_ms!=null?' · Lần gần nhất '+data.assist.latency_ms+' ms':'');
        } catch(e){status.textContent=e.message;}
        finally {busy=false;timer=setTimeout(monitor,15000);}
    }
    document.addEventListener('visibilitychange',monitor);
    document.addEventListener('shown.bs.collapse',monitor);
    test.addEventListener('click',async ()=>{
        const command=text.value.trim();
        if(!command || test.disabled || !confirm('Gửi lệnh này tới Assist? Thiết bị thật có thể thay đổi trạng thái.\n'+command)) return;
        test.disabled=true;
        loading('show');
        try {
            if (keep.checked && !chat) chat=Array.from(crypto.getRandomValues(new Uint8Array(16)),n=>n.toString(16).padStart(2,'0')).join('');
            reset.disabled=!chat;
            const result=await requestAssist(chat ? {text:command,chat} : {text:command});
            const state={done:'Đã thực hiện',answer:'Đã trả lời',error:'Lỗi',unknown:'Chưa xác nhận'};
            reply.textContent=state[result.status]+' · '+result.latency_ms+' ms · '+result.message;
        } catch(e){reply.textContent=e.message;}
        finally {test.disabled=false;loading('hide');}
    });
    text.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault();});
    ws.addEventListener('change', () => { if (source.value !== 'assist') manual = ws.checked; });
    function syncSource() {
        panel.hidden = source.value !== 'assist';
        monitor();
        ws.disabled = source.value === 'assist';
        ws.checked = ws.disabled || manual;
    }
    source.addEventListener('change', syncSource);
    syncSource();
});

async function vbotAudioTool(mode, capture, playback) {
    const token = window.VBOT_CSRF_TOKEN || '';
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 22000);
    loading('show');
    try {
        const result = await fetch('includes/php_ajax/Audio_Calibration.php', {
            method:'POST', headers:{'X-CSRF-Token':token}, signal:controller.signal,
            body:new URLSearchParams({mode, capture, playback, csrf_token:token})
        });
        const reply = await result.json();
        if (!reply.success) throw Error(reply.message || 'Không đọc được thiết bị.');
        return reply.data;
    } finally {
        clearTimeout(timeout);
        loading('hide');
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const get = id => document.getElementById(id);
    if (!get('audio_preset_map')) return;
    const {profiles,routes,os} = JSON.parse(get('audio_preset_map').textContent);
    const audio = get('audio_processing_reset_defaults'), mixer = get('alsa_mixer_reset_defaults');
    const apply = get('calibrate_apply'), output = get('calibrate_result'), probe = get('calibrate_probe');
    const choice = dir => get('alsa_'+dir)?.value || '';
    let suggestion = null, revision = 0;
    function refresh() {
        revision++;
        suggestion = null;
        apply.hidden = true;
        output.textContent = '';
        const capture = choice('capture'), playback = choice('playback');
        const mic = routes.capture[capture], speaker = routes.playback[playback];
        const label = board => profiles[board]?.audio.label || 'Đã ngắt kết nối';
        const micLabel = !capture && mic==='generic' ? 'Theo ID Mic' : label(mic);
        get('audio_preset_label').textContent = os+' · Mic: '+micLabel;
        audio.disabled = !mic;
        audio.dataset.boardPreset = JSON.stringify(profiles[mic]?.audio || null);
        const fields = {}, hub = {capture:'',playback:''};
        for (const [dir,board,value] of [['capture',mic,capture],['playback',speaker,playback]]) {
            if (board==='vbot_one_hub') {
                if (dir==='playback' || value==='vbot_hub_microphone') hub[dir]=value;
                continue;
            }
            for (const [id,v] of Object.entries(profiles[board]?.mixer.fields || {})) {
                const isOutput = /_(speaker|playback)$/.test(id);
                if (id==='alsa_mixer_persist_state' || isOutput===(dir==='playback')) fields[id]=v;
            }
        }
        const title = 'Mic: '+micLabel+' · Loa: '+label(speaker);
        mixer.dataset.boardPreset=JSON.stringify({label:title,fields,hub});
        mixer.disabled = !hub.capture && !hub.playback && !Object.keys(fields).length;
        get('mixer_preset_label').textContent = title+(mixer.disabled?' · Chưa có bộ thông số mixer phù hợp.':'');
    }
    for (const id of ['alsa_capture','alsa_playback','calibrate_probe']) get(id)?.addEventListener('change',refresh);
    refresh();
    get('calibrate_audio').addEventListener('click',async function(){
        const capture=choice('capture'), playback=probe.checked ? choice('playback') : '';
        if (!capture || !routes.capture[capture]) return show_message('Hãy chọn một mic ALSA đang kết nối để đo.');
        if (probe.checked && (!playback || !routes.playback[playback])) return show_message('Hãy chọn loa ALSA đang kết nối.');
        if (probe.checked && !confirm('Giảm âm lượng trước khi thử. Phát một tín hiệu ngắn sau 1 giây thu trong yên lặng?')) return;
        const current=revision;
        this.disabled=true;
        apply.hidden=true;
        output.textContent=probe.checked?'Đang đo độ trễ. Giữ yên lặng…':'Giữ yên lặng giây đầu, sau đó nói trong hai giây.';
        try {
            const result=await vbotAudioTool('measure',capture,playback);
            if (current!==revision) return;
            const lines=result.channels.map((c,i)=>(i?'Phải':'Trái')+' · RMS '+c.rms+' dBFS · Đỉnh '+c.peak+' dBFS · '+c.clip+' mẫu clipping');
            lines.push('Chênh lệch hai kênh: '+result.difference+' dB.');
            if(result.speech_delta_db!=null) lines.push('Mức tăng so với nền: '+result.speech_delta_db+' dB.');
            if (probe.checked) lines.push(result.delay_ms===null?'Không đủ tín hiệu để đo trễ.':
                'Trễ vòng loa → mic ước tính: '+result.delay_ms+' ms (gồm bộ đệm ALSA, không tự ghi vào AEC3).');
            if (result.pcm_db?.length) {
                lines.push('USB PCM: '+result.pcm_db.join(' / ')+' dB.'+
                    (result.pcm_db.some(v=>v < -6)?' Loa đang giảm trên 6 dB. Kiểm tra mixer nếu nghe nhỏ.':''));
            }
            if (result.channels.some(c=>c.clip>0)) {
                lines.push('Mic bị clipping. Giảm gain đầu vào và đo lại trước khi áp dụng.');
            } else if (result.channels.some(c=>c.rms<=-90) || result.difference>10) {
                lines.push('Kiểm tra lại hai kênh mic trước khi hiệu chỉnh.');
            } else {
                const noisy=result.channels.some(c=>c.rms>-40);
                suggestion={audio_noise_suppression:noisy?'moderate':'low'};
                if (!probe.checked && result.speech_delta_db>=12) {
                    suggestion.aec3_capture_gain=result.gain;
                    lines.push('Gain thu đề xuất '+result.gain+'×.');
                } else lines.push('Giữ nguyên gain. Để đo gain, tắt tín hiệu thử và nói rõ sau giây đầu.');
                lines.push('Khử ồn đề xuất '+suggestion.audio_noise_suppression+'. Nhấn Lưu Cài Đặt sau khi điền để áp dụng.');
                apply.hidden=false;
            }
            output.textContent=lines.join('\n');
        } catch(e){output.textContent=e.message;}
        finally {this.disabled=false;}
    });
    apply.addEventListener('click',()=>{
        if (!suggestion) return;
        for(const [id,value] of Object.entries(suggestion)){
            const field=get(id);
            if (!field) continue;
            field.value=String(value);
            field.dispatchEvent(new Event('change',{bubbles:true}));
        }
        apply.hidden=true;
        showMessagePHP('Đã điền đề xuất. Kiểm tra và nhấn Lưu Cài Đặt để lưu.',5);
    });
});

function resetMicrophoneBoardDefaults(button) {
    try {
        const preset = JSON.parse(button.dataset.boardPreset || 'null');
        if (!preset || !preset.fields) {
            throw new Error('Không nhận diện được thiết bị thu âm.');
        }
        const fields = Object.entries(preset.fields).map(([id, value]) => {
            const element = document.getElementById(id);
            if (!element) throw new Error('Không tìm thấy mục cấu hình: ' + id);
            return {element, value};
        });
        fields.forEach(({element, value}) => {
            if (element.type === 'checkbox') element.checked = value === true;
            else element.value = String(value);
            element.dispatchEvent(new Event('input', {bubbles: true}));
            element.dispatchEvent(new Event('change', {bubbles: true}));
        });
        showMessagePHP('Đã điền thông số mặc định cho ' + preset.label + '. Nhấn Lưu Cài Đặt để lưu.', 6);
    } catch (error) {
        show_message('Không đặt lại được thông số mic: ' + error.message);
    }
}

function resetLANCallBoardDefaults(button) {
    try {
        const preset = JSON.parse(button.dataset.boardPreset || 'null');
        if (!preset || !['i2s', 'wm8960'].includes(preset.board) || !preset.fields) {
            throw new Error('Không nhận diện được thông số mặc định của mạch.');
        }
        const fields = Object.entries(preset.fields).map(([id, value]) => {
            const element = document.getElementById(id);
            if (!element) throw new Error('Không tìm thấy mục cấu hình: ' + id);
            return {element, value};
        });
        fields.forEach(({element, value}) => {
            if (element.type === 'checkbox') element.checked = value === true;
            else element.value = String(value);
            element.dispatchEvent(new Event('input', {bubbles: true}));
            element.dispatchEvent(new Event('change', {bubbles: true}));
        });
        showMessagePHP('Đã điền thông số gọi LAN mặc định cho ' + preset.label + '. Nhấn Lưu Cài Đặt để lưu.', 6);
    } catch (error) {
        show_message('Không đặt lại được thông số gọi LAN: ' + error.message);
    }
}

async function resetALSAMixerBoardDefaults(button) {
    try {
        const preset = JSON.parse(button.dataset.boardPreset || 'null');
        if (!preset || !preset.fields) {
            throw new Error('Không đọc được thông số ALSA Mixer mặc định.');
        }
        const hub=preset.hub;
        if(hub && (hub.capture || hub.playback)){
            const levels=[hub.capture?'Mic ALSA 255/255':'',hub.playback?'PCM loa 0 dB':'',
                hub.playback==='vbot_hub_speaker'?'Loa ALSA 250/255':''].filter(Boolean);
            if(!confirm('Dừng nhạc trước khi tiếp tục. Áp dụng ngay trên One Hub: '+levels.join(', ')+'? Âm lượng có thể tăng mạnh.')) return;
            const result=await vbotAudioTool('reset',hub.capture,hub.playback);
            showMessagePHP('Đã áp dụng trên Hub: '+result.controls.join(', '),6);
            if (!Object.keys(preset.fields).length) return;
        }
        const fields = Object.entries(preset.fields).map(([id, value]) => {
            const element = document.getElementById(id);
            if (!element) throw new Error('Không tìm thấy mục cấu hình: ' + id);
            return {element, value};
        });
        fields.forEach(({element, value}) => {
            if (element.type === 'checkbox') element.checked = value === true;
            else element.value = String(value);
            element.dispatchEvent(new Event('input', {bubbles: true}));
            element.dispatchEvent(new Event('change', {bubbles: true}));
        });
        showMessagePHP('Đã điền thông số ALSA Mixer mặc định (' + preset.label + '). Nhấn Lưu Cài Đặt để lưu.', 6);
    } catch (error) {
        show_message('Không đặt lại được thông số ALSA Mixer: ' + error.message);
    }
}

//Tạo Mac Giả
function random_mac_address(inputId) {
	const input = document.getElementById(inputId);
	if (!input) {
		show_message("không tìm thấy thẻ input có id là: "+inputId);
		return;
	}
	const hex = "0123456789abcdef";
	let mac = [];
	for (let i = 0; i < 6; i++) {
		mac.push(
			hex[Math.floor(Math.random() * 16)] +
			hex[Math.floor(Math.random() * 16)]
		);
	}
	let firstByte = parseInt(mac[0], 16);
	firstByte = (firstByte | 0x02) & 0xFE;
	mac[0] = firstByte.toString(16).padStart(2, "0");
	mac_fake = mac.join(":");
	input.value = mac_fake
	showMessagePHP("Tạo địa chỉ MAC giả thành công: " +mac_fake, 5);
	show_message("Tạo địa chỉ MAC giả thành công: <b>" +mac_fake+ "</b> Bạn cần bật kích hoạt: <b>Fake Mac Verification</b> và <b>Lưu Cài Đặt</b> trước, sau đó mới nhấn nút: <b>Hủy Liên Kết Và Đặt Lại Dữ Liệu</b> để tiến hành xác thực kích hoạt lại với máy chủ Xiaozhi");
}

// Cấu hình 2 Micro (Dual-Mic Beamforming) & Đo trực tiếp VU Meter L/R + DOA
(function () {
    let dualMicPollTimer = null;
    let dualMicInFlight = false;

    function syncDualMicBoxVisibility() {
        const chk = document.getElementById('dual_mic_active');
        const box = document.getElementById('dual_mic_options_box');
        if (chk && box) {
            box.style.display = chk.checked ? '' : 'none';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const chk = document.getElementById('dual_mic_active');
        if (chk) {
            chk.addEventListener('change', syncDualMicBoxVisibility);
            syncDualMicBoxVisibility();
        }
    });

    function rmsToBarPct(rms) {
        const val = Math.max(0, Number(rms) || 0);
        if (val <= 1) return 0;
        // Thang log dễ quan sát cả tiếng nhỏ và tiếng lớn (từ RMS ~15 đến ~8000)
        const pct = Math.round((Math.log10(val) - 1.0) * 34);
        return Math.max(2, Math.min(100, pct));
    }

    function updateDualMicMeterUi(dm) {
        const statusEl = document.getElementById('dual_mic_live_status');
        const barL = document.getElementById('dual_mic_bar_l');
        const barR = document.getElementById('dual_mic_bar_r');
        const txtL = document.getElementById('dual_mic_rms_l_txt');
        const txtR = document.getElementById('dual_mic_rms_r_txt');
        const doaEl = document.getElementById('dual_mic_doa_txt');
        const gainEl = document.getElementById('dual_mic_gain_txt');
        const cohEl = document.getElementById('dual_mic_coh_txt');
        if (!statusEl || !barL || !barR) return;

        const rmsL = Math.round(Number(dm.rms_l) || 0);
        const rmsR = Math.round(Number(dm.rms_r) || 0);
        const peakL = Math.round(Number(dm.peak_l) || 0);
        const peakR = Math.round(Number(dm.peak_r) || 0);
        const pctL = rmsToBarPct(rmsL);
        const pctR = rmsToBarPct(rmsR);

        barL.style.width = pctL + '%';
        barR.style.width = pctR + '%';
        barL.className = 'progress-bar ' + (peakL >= 31000 ? 'bg-danger' : 'bg-success');
        barR.className = 'progress-bar ' + (peakR >= 31000 ? 'bg-danger' : 'bg-info');
        if (txtL) txtL.textContent = 'RMS: ' + rmsL + ' | Peak: ' + peakL;
        if (txtR) txtR.textContent = 'RMS: ' + rmsR + ' | Peak: ' + peakR;
        if (doaEl) doaEl.textContent = (Number(dm.doa_deg) || 0).toFixed(1) + '°';
        if (gainEl) gainEl.textContent = (Number(dm.gain_ratio_db) || 0).toFixed(2) + ' dB';
        if (cohEl) cohEl.textContent = (Number(dm.coherence) || 0).toFixed(2);

        const hw = vbotEscapeHtml(dm.hw_mode || 'unknown');
        const eff = vbotEscapeHtml(dm.effective_mode || 'off');
        if (dm.fallback_active) {
            const reasonMap = {
                left_silent: 'Mic Trái không có tín hiệu (tự động chuyển sang Mic Phải)',
                right_silent: 'Mic Phải không có tín hiệu (tự động chuyển sang Mic Trái)',
                left_railed: 'Mic Trái bị bão hòa/chập chân (tự động chuyển sang Mic Phải)',
                right_railed: 'Mic Phải bị bão hòa/chập chân (tự động chuyển sang Mic Trái)',
                identical_lr_mono: '2 kênh L/R giống hệt nhau (driver mono, tự tắt beamforming)',
                mono_hardware: 'Phần cứng mic hiện tại chỉ hỗ trợ 1 kênh (tự động chạy 1 Mic)',
                pvrecorder_or_inactive: 'Đang dùng PvRecorder hoặc chưa bật chế độ 2 Mic',
                recorder_stopped: 'Microphone chưa khởi động',
            };
            const rText = reasonMap[dm.fallback_reason] || String(dm.fallback_reason || 'Đang chạy dự phòng 1 Mic');
            statusEl.innerHTML = '<span class="badge bg-warning text-dark me-1">Fail-Safe 1 Mic</span> '
                + vbotEscapeHtml(rText) + ' <span class="text-muted">(' + hw + ' · ' + eff + ')</span>';
        } else if (dm.dual_mic_enabled) {
            statusEl.innerHTML = '<span class="badge bg-success me-1">2 Mic Hoạt Động</span> '
                + 'Phần cứng: <b>' + hw + '</b> · Chế độ: <b>' + eff + '</b>'
                + (dm.aec_frozen ? ' <span class="badge bg-secondary ms-1">AEC Eco Lock</span>' : '');
        } else {
            statusEl.innerHTML = '<span class="badge bg-secondary me-1">Chế độ 1 Mic mặc định</span> '
                + 'Phần cứng: <b>' + hw + '</b> (bật "Kích hoạt 2 Micro" và Lưu + khởi động lại VBot để kích hoạt 2 Mic)';
        }
    }

    function pollDualMicOnce() {
        if (dualMicInFlight) return;
        dualMicInFlight = true;
        fetch('includes/php_ajax/Check_Connection.php?dual_mic_stats=1', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                const statusEl = document.getElementById('dual_mic_live_status');
                if (data && data.success && data.dual_mic) {
                    updateDualMicMeterUi(data.dual_mic);
                } else if (statusEl) {
                    statusEl.innerHTML = '<span class="text-danger">' + vbotEscapeHtml((data && data.message) || 'Không đọc được trạng thái 2 Mic.') + '</span>';
                }
            })
            .catch(function (err) {
                const statusEl = document.getElementById('dual_mic_live_status');
                if (statusEl) {
                    statusEl.innerHTML = '<span class="text-danger">Lỗi kết nối đo 2 Mic: ' + vbotEscapeHtml(String(err)) + '</span>';
                }
            })
            .finally(function () {
                dualMicInFlight = false;
            });
    }

    window.toggleDualMicLiveMeter = function () {
        const panel = document.getElementById('dual_mic_live_panel');
        const btn = document.getElementById('btn_toggle_dual_mic_meter');
        if (!panel || !btn) return;
        if (dualMicPollTimer !== null) {
            clearInterval(dualMicPollTimer);
            dualMicPollTimer = null;
            btn.innerHTML = '<i class="bi bi-play-fill"></i> Bắt đầu đo trực tiếp';
            btn.className = 'btn btn-sm btn-outline-primary rounded-pill';
            return;
        }
        panel.style.display = '';
        btn.innerHTML = '<i class="bi bi-stop-fill"></i> Dừng đo';
        btn.className = 'btn btn-sm btn-danger rounded-pill';
        pollDualMicOnce();
        dualMicPollTimer = setInterval(pollDualMicOnce, 250);
    };

    let micAbRecording = false;
    window.startMicAbTest = function (mode, durationSec) {
        if (micAbRecording) return;
        const statusEl = document.getElementById('dual_mic_ab_status');
        const playersEl = document.getElementById('dual_mic_ab_players');
        const btnProc = document.getElementById('btn_mic_ab_processed');
        const btnRaw = document.getElementById('btn_mic_ab_raw_lr');
        if (!statusEl || !playersEl) return;

        const dur = Math.max(2, Math.min(8, Number(durationSec) || 5));
        const reqMode = (mode === 'raw_lr') ? 'raw_lr' : 'processed';
        micAbRecording = true;
        if (btnProc) btnProc.disabled = true;
        if (btnRaw) btnRaw.disabled = true;

        let remain = dur;
        const modeDesc = (reqMode === 'raw_lr') ? 'tách riêng Mic Trái & Phải gốc' : 'đầu ra 2 Mic gửi STT';
        statusEl.innerHTML = '<span class="badge bg-danger me-1">ĐANG THU</span> Hãy nói bình thường (' + modeDesc + ')... còn <b>' + remain + 's</b>';
        const cdTimer = setInterval(function () {
            remain = Math.max(0, remain - 1);
            if (remain > 0) {
                statusEl.innerHTML = '<span class="badge bg-danger me-1">ĐANG THU</span> Hãy nói bình thường (' + modeDesc + ')... còn <b>' + remain + 's</b>';
            } else {
                statusEl.innerHTML = '<span class="badge bg-info text-dark me-1">ĐANG ĐÓNG GÓI</span> Đang hoàn tất tệp WAV...';
            }
        }, 1000);

        const body = new URLSearchParams({
            mic_ab_record: '1',
            mode: reqMode,
            duration: String(dur),
            csrf_token: window.VBOT_CSRF_TOKEN || ''
        });
        fetch('includes/php_ajax/Check_Connection.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': window.VBOT_CSRF_TOKEN || '' },
            body: body
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.success) {
                    statusEl.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>'
                        + vbotEscapeHtml((data && data.message) || 'Thu thử thất bại.') + '</span>';
                    return;
                }
                const m = data.metrics || {};
                let extra = '';
                if (reqMode === 'processed') {
                    const cohTxt = (m.avg_coherence !== null && m.avg_coherence !== undefined) ? (' · Coherence TB: <b>' + Number(m.avg_coherence).toFixed(2) + '</b>') : '';
                    const doaTxt = (m.avg_doa_deg !== null && m.avg_doa_deg !== undefined) ? (' · DOA TB: <b>' + Number(m.avg_doa_deg).toFixed(1) + '°</b>') : '';
                    extra = cohTxt + doaTxt;
                }
                statusEl.innerHTML = '<span class="badge bg-success me-1">HOÀN TẤT</span> '
                    + vbotEscapeHtml(data.message || 'Đã thu xong')
                    + ' <span class="text-muted">(' + vbotEscapeHtml(data.hw_mode || '') + ' · ' + vbotEscapeHtml(data.recorded_at || '') + ')</span>' + extra;

                const tracks = Array.isArray(data.tracks) ? data.tracks : [];
                const ts = Date.now();
                const colClass = tracks.length > 1 ? 'col-md-6' : 'col-12';
                let html = '';
                for (let i = 0; i < tracks.length; i++) {
                    const tr = tracks[i] || {};
                    const tKey = String(tr.track || 'processed');
                    const audioUrl = 'includes/php_ajax/Check_Connection.php?mic_ab_audio=' + encodeURIComponent(tKey) + '&_t=' + ts;
                    const peakWarn = (Number(tr.peak) || 0) >= 31000 ? ' <span class="badge bg-danger">Clipping!</span>' : '';
                    html += '<div class="' + colClass + '">'
                        + '<div class="border rounded p-2 bg-light">'
                        + '<div class="d-flex justify-content-between align-items-center small mb-1">'
                        + '<strong>' + vbotEscapeHtml(tr.label || tKey) + '</strong>'
                        + '<span class="text-muted">RMS: ' + vbotEscapeHtml(String(tr.rms ?? 0)) + ' | Peak: ' + vbotEscapeHtml(String(tr.peak ?? 0)) + peakWarn + '</span>'
                        + '</div>'
                        + '<audio controls preload="none" class="w-100" style="height:36px;" src="' + audioUrl + '"></audio>'
                        + '</div></div>';
                }
                playersEl.innerHTML = html;
            })
            .catch(function (err) {
                statusEl.innerHTML = '<span class="text-danger">Lỗi kết nối thu thử Micro: ' + vbotEscapeHtml(String(err)) + '</span>';
            })
            .finally(function () {
                clearInterval(cdTimer);
                micAbRecording = false;
                if (btnProc) btnProc.disabled = false;
                if (btnRaw) btnRaw.disabled = false;
            });
    };

    window.addEventListener('beforeunload', function () {
        if (dualMicPollTimer !== null) {
            clearInterval(dualMicPollTimer);
            dualMicPollTimer = null;
        }
    });
})();

document.addEventListener('submit', event=>{
    const form=event.target;
    if(form.id!=='hotwordForm'||event.submitter?.formNoValidate) return;
    const bad=Array.from(form.elements).find(e=>e.willValidate && e.getClientRects().length && !e.validity.valid);
    if(bad){event.preventDefault();event.stopImmediatePropagation();bad.reportValidity();}
},true);
