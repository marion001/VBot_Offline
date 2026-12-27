<?php
// Keep the two transaction handlers separate so each retains its own rollback rules.
define('VBOT_UPDATE_PAGE', true);
$section = ($_POST['update_section'] ?? $_SERVER['HTTP_X_VBOT_UPDATE_SECTION'] ?? $_GET['section'] ?? '') === 'interface' ? 'interface' : 'program';
$handler = $section;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['vbot_install'])) {
    $program = ($_POST['install_program'] ?? '') === '1';
    $interface = ($_POST['install_interface'] ?? '') === '1';
    if (!$program && !$interface) {
        http_response_code(400);
        exit('Hãy chọn ít nhất một thành phần để cập nhật.');
    }
    $handler = $program ? 'program' : 'interface';
    unset($_POST['Backup_Upgrade_Interface'], $_POST['Backup_Upgrade_Program'],
          $_POST['Check_For_Upgrade'], $_POST['update_both_program_and_webui']);
    if ($program && $interface) $_POST['update_both_program_and_webui'] = '1';
    if ($program) $_POST['Backup_Upgrade_Program'] = 'yes_vbot_upgrade';
    else $_POST['Backup_Upgrade_Interface'] = 'yes_interface_upgrade';
}
define('VBOT_UPDATE_INTERFACE', $handler === 'interface');
define('VBOT_UPDATE_SWITCHED', $handler !== $section);

function vbotApplyUpdateSelection($config)
{
    if (!VBOT_UPDATE_SWITCHED) return;
    // Do not apply the other component's paths or cloud options.
    $key = VBOT_UPDATE_INTERFACE ? 'web_interface' : 'vbot_program';
    $settings = $config['backup_upgrade'] ?? [];
    $component = $settings[$key] ?? [];
    $_POST['keep_the_file_folder'] = $component['upgrade']['keep_file_directory'] ?? [];
    $_POST['exclude_files_folder'] = $component['backup']['exclude_files_folder'] ?? [];
    $_POST['exclude_file_format'] = $component['backup']['exclude_file_format'] ?? [];
    unset($_POST['make_a_backup_before_updating'], $_POST['auto_restart_vbot'],
          $_POST['web_interface_cloud_backup_khi_cap_nhat'], $_POST['vbot_program_cloud_backup_khi_cap_nhat']);
    if (!empty($component['upgrade']['backup_before_updating'])) $_POST['make_a_backup_before_updating'] = 'on';
    if (!empty($settings['advanced_settings']['restart_vbot'])) $_POST['auto_restart_vbot'] = 'on';
    // Never start a cloud transfer the user did not explicitly select.
    $sound = isset($_POST['sound_updated_the_program_successfully']) || isset($_POST['sound_updated_the_interface_successfully']);
    if ($sound) $_POST[VBOT_UPDATE_INTERFACE ? 'sound_updated_the_interface_successfully' : 'sound_updated_the_program_successfully'] = 'on';
}
// Only return the form to tab requests. Full pages contain the login detection script.
$fragment = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET'
    && in_array($_SERVER['HTTP_X_VBOT_UPDATE_SECTION'] ?? '', ['program', 'interface'], true);
if ($fragment) {
    header('Cache-Control: private, no-store');
    ob_start();
}
require __DIR__ . (VBOT_UPDATE_INTERFACE ? '/_Dashboard.php' : '/_Program.php');
if ($fragment) {
    $page = ob_get_clean();
    $tag = 'data-update-section="' . $handler . '"';
    $pos = strpos($page, $tag);
    $start = $pos === false ? false : strrpos(substr($page, 0, $pos), '<form ');
    $end = $pos === false ? false : strpos($page, '</form>', $pos);
    if ($start === false || $end === false) {
        http_response_code(500);
        exit('Không đọc được biểu mẫu cập nhật.');
    }
    echo substr($page, $start, $end + 7 - $start);
}
