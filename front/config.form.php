<?php

/*
   ------------------------------------------------------------------------
   QR Code Label
   Copyright (C) 2026 by Etienne Gaillard
   ------------------------------------------------------------------------
   LICENSE: AGPL License 3.0 or (at your option) any later version
   ------------------------------------------------------------------------
 */

use GlpiPlugin\Qrcodelabel\Config;
use GlpiPlugin\Qrcodelabel\Fields;
use GlpiPlugin\Qrcodelabel\Label;
use GlpiPlugin\Qrcodelabel\Printprofile;

// GLPI 10 serves plugin front files as plain PHP scripts: bootstrap GLPI here
// (this also validates the CSRF token of the POST). GLPI 11 has already booted
// through its Symfony kernel (LegacyFileLoadController) and defined GLPI_ROOT.
if (!defined('GLPI_ROOT')) {
   include __DIR__ . '/../../../inc/includes.php';
}

// Gated on the plugin's own right (not core "config") so a profile such as
// Technician can manage QR Code Label settings without full GLPI setup rights.
Session::checkRight('plugin_qrcodelabel_config', UPDATE);
// CSRF is auto-validated by GLPI because $PLUGIN_HOOKS['csrf_compliant'] is set;
// calling Session::checkCSRF() here a second time consumes the single-use token
// and breaks multi-button forms (saveConfig / dropLogo / uploadLogo / pp_*).

$docDir = GLPI_PLUGIN_DOC_DIR . '/qrcodelabel';

// Whitelists for input validation. The tape list is read from the renderer
// itself (Label::getTapeSizeKeys) so adding a preset cannot be forgotten here:
// a stale hardcoded list silently reset the choice to 36mm on save.
$validTapeSizes    = Label::getTapeSizeKeys() ?: ['24mm', '25mm', '36mm', '50mm'];
$validColorModes   = ['bw', 'mono', 'color', 'inverse', 'inverse_mono'];
$validPageSizes    = ['A4', 'A3', 'LETTER', 'LEGAL'];
$validOrientations = ['Portrait', 'Landscape'];
$validOutputFormats = ['pdf', 'png', 'both'];

/**
 * Persist the global settings that live in the page header (print parameters
 * and output format). Every button of the page submits them, so every button
 * that is meant to save the page must write them — otherwise a change such as
 * "Output format = PNG" is silently dropped as soon as another section of the
 * form owns the click.
 *
 * The label list and the line spacing are NOT part of this: they may belong to
 * a print profile, so they are handled by the caller.
 *
 * @param array $post  Posted values.
 * @param array $extra Additional validated columns (label_fields, line_spacing).
 */
$saveGlobalSettings = static function (array $post, array $extra = []) use (
   $validTapeSizes,
   $validColorModes,
   $validPageSizes,
   $validOrientations,
   $validOutputFormats
): void {
   // Read the stored row first: a dropdown that is missing from the POST must
   // keep its current value, not fall back to the default. A button that lives
   // in another section of the page used to submit the form without the tape
   // size, which silently reset a 90 × 40 mm choice back to 36 mm.
   $config  = new Config();
   $exists  = $config->getFromDB(1);
   $current = $exists ? $config->fields : [];
   $stored  = static function (string $key, string $fallback) use ($current): string {
      return (string)($current[$key] ?? $fallback);
   };

   // Validate and sanitize inputs against whitelists
   $tapeSize = in_array($post['tape_size'] ?? '', $validTapeSizes, true)
      ? $post['tape_size'] : $stored('tape_size', '36mm');
   $colorMode = in_array($post['color_mode'] ?? '', $validColorModes, true)
      ? $post['color_mode'] : $stored('color_mode', 'bw');
   $showDate = (int)(bool)($post['show_date'] ?? 1);
   $pageSize = in_array($post['page_size'] ?? '', $validPageSizes, true)
      ? $post['page_size'] : $stored('page_size', 'A4');
   $orientation = in_array($post['orientation'] ?? '', $validOrientations, true)
      ? $post['orientation'] : $stored('orientation', 'Portrait');
   $ownerText = array_key_exists('owner_text', $post)
      ? mb_substr(trim((string)$post['owner_text']), 0, 255)
      : $stored('owner_text', '');
   $outputFormat = in_array($post['output_format'] ?? '', $validOutputFormats, true)
      ? $post['output_format'] : $stored('output_format', 'pdf');
   $showLocation = (int)(bool)($post['show_location'] ?? 0);
   $printRotate  = array_key_exists('print_rotate', $post)
      ? Label::sanitizeRotation($post['print_rotate'])
      : (int)$stored('print_rotate', '0');

   $values = [
      'id'            => 1,
      'tape_size'     => $tapeSize,
      'color_mode'    => $colorMode,
      'show_date'     => $showDate,
      'page_size'     => $pageSize,
      'orientation'   => $orientation,
      'owner_text'    => $ownerText,
      'output_format' => $outputFormat,
      'show_location' => $showLocation,
      'print_rotate'  => $printRotate,
   ] + $extra;

   if ($exists) {
      $config->update($values);
   } else {
      // Create if missing (through CommonDBTM so input escaping is handled
      // the same way as for update() on GLPI 10 and 11)
      $config->add($values);
   }
};

/**
 * Persist the global configuration.
 *
 * @param array      $post   Posted values.
 * @param array|null $fields Label field list (null = leave the stored list untouched).
 */
$saveConfig = static function (array $post, ?array $fields) use (
   $saveGlobalSettings,
   $validTapeSizes
): void {
   global $DB;

   // Per-profile label content: when the editor targets a print profile, the
   // field list and the line spacing belong to that profile.
   $lfTarget = (string)($post['lf_target'] ?? 'global');
   if (preg_match('/^p(\d+)$/', $lfTarget, $m)
       && $DB->tableExists('glpi_plugin_qrcodelabel_printprofiles')
       && $DB->fieldExists('glpi_plugin_qrcodelabel_printprofiles', 'label_fields')) {
      $pid  = (int)$m[1];
      $hasSpacing = array_key_exists('lf_spacing', $post)
         && $DB->fieldExists('glpi_plugin_qrcodelabel_printprofiles', 'line_spacing');
      // The profile row's tape dropdown is part of the same form, so it is
      // posted with each save button. Persist it here as well: a user who
      // changes the tape and then clicks "Save label content" (instead of the
      // row's own Save) otherwise keeps the old geometry.
      $tapeKey  = "pp_tape_{$pid}";
      $hasTape  = array_key_exists($tapeKey, $post);
      if ($fields !== null || $hasSpacing || $hasTape) {
         $profile = new Printprofile();
         if ($profile->getFromDB($pid)) {
            $update = ['id' => $pid];
            if ($fields !== null) {
               $update['label_fields'] = empty($fields) ? null : Fields::encode($fields);
            }
            if ($hasSpacing) {
               // Empty / non-numeric means "inherit the global spacing".
               $raw = $post['lf_spacing'];
               $update['line_spacing'] = (is_numeric($raw) && (float)$raw > 0)
                  ? Fields::spacing($raw)
                  : null;
            }
            if ($hasTape && in_array((string)$post[$tapeKey], $validTapeSizes, true)) {
               $update['tape_size'] = (string)$post[$tapeKey];
            }
            $profile->update($update);
            Session::addMessageAfterRedirect(__('Label content saved to the print profile.', 'qrcodelabel'));
         }
      }

      // A dedicated action of the content editor (save / reorder / delete /
      // reset) only touches the profile. The main "Save" button, however, must
      // persist the whole page: the global settings (output format, tape size,
      // ...) are part of the same form and used to be dropped here, which made
      // "I selected PNG, it still downloads a PDF" look like a generation bug.
      if (!isset($post['saveConfig'])) {
         return;
      }
      // Keep the profile rows (and its spacing) out of the global columns.
      $fields = null;
      unset($post['lf_spacing']);
   }

   $extra = [];

   // Guard against writing the new column before its migration ran.
   if ($fields !== null && $DB->fieldExists('glpi_plugin_qrcodelabel_configs', 'label_fields')) {
      $extra['label_fields'] = empty($fields) ? '' : Fields::encode($fields);
   }

   // Line spacing: absent key = leave untouched, empty value = back to default.
   if (array_key_exists('lf_spacing', $post)
       && $DB->fieldExists('glpi_plugin_qrcodelabel_configs', 'line_spacing')) {
      $extra['line_spacing'] = Fields::spacing($post['lf_spacing']);
   }

   $saveGlobalSettings($post, $extra);
   Session::addMessageAfterRedirect(__('Configuration saved.', 'qrcodelabel'));
};

// ── Profile actions (single-form approach with pp_* fields) ────────────────
$profileAction = $_POST['profile_action'] ?? '';
$profileId     = (int)($_POST['profile_id'] ?? 0);

if ($profileAction === 'update' && $profileId > 0) {
   $pName = mb_substr(trim($_POST["pp_name_{$profileId}"] ?? ''), 0, 100);
   if ($pName !== '') {
      // A value that is missing or outside the whitelist must keep what the
      // profile already has instead of being reset to the default.
      $pTapeSize    = in_array($_POST["pp_tape_{$profileId}"] ?? '', $validTapeSizes, true)
         ? $_POST["pp_tape_{$profileId}"] : null;
      $pColorMode   = in_array($_POST["pp_color_{$profileId}"] ?? '', $validColorModes, true)
         ? $_POST["pp_color_{$profileId}"] : 'bw';
      $pShowDate    = (int)(bool)($_POST["pp_date_{$profileId}"] ?? 1);
      $pPageSize    = in_array($_POST["pp_page_{$profileId}"] ?? '', $validPageSizes, true)
         ? $_POST["pp_page_{$profileId}"] : 'A4';
      $pOrientation = in_array($_POST["pp_orient_{$profileId}"] ?? '', $validOrientations, true)
         ? $_POST["pp_orient_{$profileId}"] : 'Portrait';
      $pIsDefault   = (int)(bool)($_POST["pp_default_{$profileId}"] ?? 0);

      if ($pIsDefault) {
         global $DB;
         $DB->update('glpi_plugin_qrcodelabel_printprofiles', ['is_default' => 0], ['is_default' => 1]);
      }

      $profile = new Printprofile();
      $pdata = [
         'id'          => $profileId,
         'name'        => $pName,
         'color_mode'  => $pColorMode,
         'show_date'   => $pShowDate,
         'page_size'   => $pPageSize,
         'orientation' => $pOrientation,
         'is_default'  => $pIsDefault,
      ];
      if ($pTapeSize !== null) {
         $pdata['tape_size'] = $pTapeSize;
      }
      $profile->update($pdata);
      Session::addMessageAfterRedirect(__('Print profile updated.', 'qrcodelabel'));
   }

   // When the label-content editor targets this profile, its Save button also
   // persists the rows and the line spacing currently shown in the editor, so
   // one click saves both the print parameters and the label content.
   global $DB;
   if (($_POST['lf_target'] ?? '') === 'p' . $profileId
       && $DB instanceof \DBmysql
       && $DB->tableExists('glpi_plugin_qrcodelabel_printprofiles')
       && $DB->fieldExists('glpi_plugin_qrcodelabel_printprofiles', 'label_fields')) {
      $fields  = Fields::fromPost($_POST);
      $hasSpacing = array_key_exists('lf_spacing', $_POST)
         && $DB->fieldExists('glpi_plugin_qrcodelabel_printprofiles', 'line_spacing');
      $profile = new Printprofile();
      if ($profile->getFromDB($profileId)) {
         $update = [
            'id'           => $profileId,
            'label_fields' => empty($fields) ? null : Fields::encode($fields),
         ];
         if ($hasSpacing) {
            $raw = $_POST['lf_spacing'];
            $update['line_spacing'] = (is_numeric($raw) && (float)$raw > 0)
               ? Fields::spacing($raw)
               : null;
         }
         $profile->update($update);
         Session::addMessageAfterRedirect(__('Label content saved to the print profile.', 'qrcodelabel'));
      }
   }

   // The profile row's own Save button submits the whole page as well, so the
   // global settings edited above it are persisted too (idempotent when the
   // user only touched the profile).
   if (isset($_POST['output_format'])) {
      $saveGlobalSettings($_POST);
   }

} else if ($profileAction === 'delete' && $profileId > 0) {
   $profile = new Printprofile();
   if ($profile->getFromDB($profileId)) {
      $profile->delete(['id' => $profileId]);
      Session::addMessageAfterRedirect(__('Print profile deleted.', 'qrcodelabel'));
   }

} else if ($profileAction === 'add') {
   $pName = mb_substr(trim($_POST['pp_name_new'] ?? ''), 0, 100);
   if ($pName !== '') {
      $pTapeSize    = in_array($_POST['pp_tape_new'] ?? '', $validTapeSizes, true)
         ? $_POST['pp_tape_new'] : '36mm';
      $pColorMode   = in_array($_POST['pp_color_new'] ?? '', $validColorModes, true)
         ? $_POST['pp_color_new'] : 'bw';
      $pShowDate    = (int)(bool)($_POST['pp_date_new'] ?? 1);
      $pPageSize    = in_array($_POST['pp_page_new'] ?? '', $validPageSizes, true)
         ? $_POST['pp_page_new'] : 'A4';
      $pOrientation = in_array($_POST['pp_orient_new'] ?? '', $validOrientations, true)
         ? $_POST['pp_orient_new'] : 'Portrait';
      $pIsDefault   = (int)(bool)($_POST['pp_default_new'] ?? 0);

      if ($pIsDefault) {
         global $DB;
         $DB->update('glpi_plugin_qrcodelabel_printprofiles', ['is_default' => 0], ['is_default' => 1]);
      }

      $profile = new Printprofile();
      $profile->add([
         'name'        => $pName,
         'tape_size'   => $pTapeSize,
         'color_mode'  => $pColorMode,
         'show_date'   => $pShowDate,
         'page_size'   => $pPageSize,
         'orientation' => $pOrientation,
         'is_default'  => $pIsDefault,
      ]);
      Session::addMessageAfterRedirect(__('Print profile added.', 'qrcodelabel'));
   } else {
      Session::addMessageAfterRedirect(
         __('Profile name is required.', 'qrcodelabel'),
         false, ERROR
      );
   }

} else if (isset($_POST['dropLogo'])) {
   // Delete logo
   if (is_file($docDir . '/logo.png')) {
      unlink($docDir . '/logo.png');
   }
   Session::addMessageAfterRedirect(__('The logo has been removed.', 'qrcodelabel'));

} else if (isset($_POST['uploadLogo']) && !empty($_FILES['logo']['name'])) {
   // Upload logo — validate file is actually an image
   $tmpFile = $_FILES['logo']['tmp_name'] ?? '';
   if ($tmpFile && is_uploaded_file($tmpFile)) {
      $finfo = @getimagesize($tmpFile);
      // Re-encode every accepted image as a real PNG: the label renderers read
      // logo.png as PNG (a JPEG/GIF stored under that name broke PDF generation),
      // and re-encoding drops any non-image payload appended to the file.
      $img = false;
      if ($finfo && in_array($finfo[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_GIF], true)) {
         $data = @file_get_contents($tmpFile);
         $img  = $data !== false ? @imagecreatefromstring($data) : false;
      }
      if ($img !== false) {
         if (!is_dir($docDir)) {
            mkdir($docDir, 0755, true);
         }
         if (!imageistruecolor($img)) {
            imagepalettetotruecolor($img);
         }
         imagealphablending($img, false);
         imagesavealpha($img, true);
         if (@imagepng($img, $docDir . '/logo.png')) {
            Session::addMessageAfterRedirect(__('Logo uploaded successfully.', 'qrcodelabel'));
         } else {
            Session::addMessageAfterRedirect(__('The logo could not be saved.', 'qrcodelabel'), false, ERROR);
         }
      } else {
         Session::addMessageAfterRedirect(
            __('Invalid file: only PNG, JPEG and GIF images are accepted.', 'qrcodelabel'),
            false, ERROR
         );
      }
   }

} else if (($_POST['field_action'] ?? '') !== '') {
   // Reorder / delete / add a line of the label content. The posted rows are
   // read first, so edits that were not saved yet are kept.
   $fields = Fields::fromPost($_POST);
   $idx    = (int)($_POST['field_idx'] ?? -1);
   $action = (string)$_POST['field_action'];

   if ($action === 'up' && $idx > 0 && $idx < count($fields)) {
      [$fields[$idx - 1], $fields[$idx]] = [$fields[$idx], $fields[$idx - 1]];
   } else if ($action === 'down' && $idx >= 0 && $idx < count($fields) - 1) {
      [$fields[$idx], $fields[$idx + 1]] = [$fields[$idx + 1], $fields[$idx]];
   } else if ($action === 'del' && $idx >= 0 && $idx < count($fields)) {
      array_splice($fields, $idx, 1);
   } else if ($action === 'add') {
      $newKey = (string)($_POST['lf_key_new'] ?? '');
      if (isset(Fields::catalogue()[$newKey]) && count($fields) < Fields::MAX_FIELDS) {
         $fields[] = [
            'key' => $newKey, 'prefix' => '', 'pt' => 6.0,
            'style' => '', 'color' => 'main', 'align' => 'L',
         ];
      }
   } else if ($action === 'reset') {
      // Empty list = "use the defaults derived from the switches below";
      // the line spacing returns to the inherited / default value as well.
      $fields = [];
      $_POST['lf_spacing'] = '';
   }

   $saveConfig($_POST, $fields);

} else if (isset($_POST['saveConfig'])) {
   $saveConfig($_POST, Fields::fromPost($_POST));
}

Html::back();
