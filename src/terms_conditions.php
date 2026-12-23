<?php
/* For licensing terms, see /license.txt */

/**
 * Permite al administrador subir el PDF de términos y condiciones
 * que se muestra en el registro de usuarios (plugin/proikos/inscription.php).
 */

$cidReset = true;

require_once __DIR__ . '/../config.php';
api_block_anonymous_users();

if (!api_is_platform_admin()) {
    api_not_allowed(true);
}

$htmlHeadXtra[] = api_get_css(api_get_path(WEB_PLUGIN_PATH) . 'proikos/css/style.css');
$plugin = ProikosPlugin::create();
$tool_name = 'Términos y condiciones';
$selfUrl = api_get_self();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Security::check_token('post')) {
        Display::addFlash(Display::return_message('La sesión del formulario expiró. Intente nuevamente.', 'error'));
        header('Location: ' . $selfUrl);
        exit;
    }
    Security::clear_token();

    $action = $_POST['action'] ?? 'upload';

    if ($action === 'restore_default') {
        if ($plugin->deleteTermsConditionsPdf()) {
            Display::addFlash(Display::return_message('Se restauró el PDF por defecto del plugin.', 'success'));
        } else {
            Display::addFlash(Display::return_message('No se pudo eliminar el PDF subido. Revise los permisos.', 'error'));
        }
    } else {
        $result = $plugin->saveTermsConditionsPdf($_FILES['terms_pdf'] ?? null);
        if ($result === true) {
            Display::addFlash(Display::return_message('PDF de términos y condiciones actualizado correctamente.', 'success'));
        } else {
            Display::addFlash(Display::return_message($result, 'error'));
        }
    }

    header('Location: ' . $selfUrl);
    exit;
}

$token = Security::get_token();
$hasCustom = $plugin->hasCustomTermsConditions();
$currentPath = $hasCustom ? $plugin->getTermsConditionsUploadedPath() : $plugin->getTermsConditionsDefaultPath();
$currentExists = is_file($currentPath);
$currentUrl = $plugin->getTermsConditionsUrl();

// Formulario de subida
$form = new FormValidator('terms_conditions', 'post', $selfUrl, null, ['enctype' => 'multipart/form-data']);
$form->addHeader('Subir nuevo PDF');
$form->addFile('terms_pdf', 'Archivo PDF', ['accept' => 'application/pdf,.pdf', 'required' => 'required']);
$form->addHtml('<p class="help-block col-sm-offset-2" style="padding-left:15px;">Solo archivos .pdf, máximo 20 MB. Reemplaza el PDF que ven los usuarios al registrarse.</p>');
$form->addHidden('action', 'upload');
$form->addHidden('sec_token', $token);
$form->addButtonUpload('Subir PDF', 'submit_terms');

// Estado actual
$info = '<div class="panel panel-default"><div class="panel-heading"><strong>PDF vigente</strong></div><div class="panel-body">';
if ($currentExists) {
    $info .= '<p><strong>Origen:</strong> ' . ($hasCustom ? 'Subido por el administrador' : 'PDF por defecto del plugin') . '</p>';
    $info .= '<p><strong>Última actualización:</strong> ' . api_convert_and_format_date(date('Y-m-d H:i:s', filemtime($currentPath)), DATE_TIME_FORMAT_LONG) . '</p>';
    $info .= '<p><strong>Tamaño:</strong> ' . format_file_size(filesize($currentPath)) . '</p>';
    $info .= '<p><a class="btn btn-default" href="' . htmlspecialchars($currentUrl, ENT_QUOTES) . '" target="_blank">'
        . Display::returnFontAwesomeIcon('file-pdf-o') . ' Ver PDF actual</a></p>';
} else {
    $info .= Display::return_message('No hay ningún PDF de términos y condiciones disponible. Suba uno.', 'warning');
}

if ($hasCustom) {
    $info .= '<form method="post" action="' . htmlspecialchars($selfUrl, ENT_QUOTES) . '" onsubmit="return confirm(\'¿Eliminar el PDF subido y volver al PDF por defecto del plugin?\');">'
        . '<input type="hidden" name="action" value="restore_default">'
        . '<input type="hidden" name="sec_token" value="' . htmlspecialchars($token, ENT_QUOTES) . '">'
        . '<button type="submit" class="btn btn-danger">' . Display::returnFontAwesomeIcon('undo') . ' Restaurar PDF por defecto</button>'
        . '</form>';
}
$info .= '</div></div>';

$actionLinks = Display::url(
    Display::return_icon('back.png', get_lang('Back'), [], ICON_SIZE_MEDIUM),
    api_get_path(WEB_PLUGIN_PATH) . 'proikos/start.php'
);

$tpl = new Template($tool_name);
$tpl->assign('actions', Display::toolbarAction('toolbar', [$actionLinks]));
$tpl->assign('content', $info . $form->returnForm());
$tpl->display_one_col_template();
