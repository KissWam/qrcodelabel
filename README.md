# QR Code Label — GLPI Plugin

[![GLPI Version](https://img.shields.io/badge/GLPI-10.0%20%7C%2011.0-blue)](https://glpi-project.org/)
[![PHP Version](https://img.shields.io/badge/PHP-7.4%E2%80%938.4-8892BF)](https://php.net/)
[![License](https://img.shields.io/badge/License-AGPL%20v3-green)](LICENSE)

Generate rich inventory labels with QR codes directly from GLPI. Designed for Brother label printers (PT-P950NW, PT-P910BT, etc.) and compatible with any printer via PDF output.

> Plugin GLPI pour générer des étiquettes d'inventaire avec QR codes. Compatible imprimantes Brother et export PDF.

## Features

- **QR codes like GLPI native** — same URL and `QRCODE,H` error correction as GLPI's built-in `BarcodeManager` (GLPI 11 `tc-lib-barcode`; TCPDF's QR encoder on GLPI 10, which does not ship `tc-lib-barcode`)
- **Rich labels** — QR code + asset name + type + serial number + location + inventory date + company logo + owner text
- **4 tape sizes** — 24mm, 25mm, 36mm, 50mm with automatic layout adaptation
- **5 color modes** — Black & White, Monochrome, Color, Inverse (white on black), Inverse Mono
- **PDF or PNG output** — A4 label sheets (PDF) or one PNG per asset for Brother P-Touch Cube (via iPrint&Label); set globally as PDF, PNG, or both
- **Print profiles** — create reusable profiles (tape size, color, page format) in admin config, select one at print time
- **Single item** — "QR Label" tab on each asset page with print-profile selection and number of copies
- **Bulk generation** — Massive Action on asset lists, just pick a profile (and a number of copies) and print
- **Download page** — after *Generate*, a page keeps the download buttons on screen (no more short-lived notification link)
- **Zero dependencies** — uses only GLPI's bundled libraries (TCPDF for PDF, tc-lib-barcode for QR)
- **GLPI 10 and 11** — fully compatible with both versions (Symfony LegacyFileLoadController support)
- **GLPI Cloud compatible** — no filesystem dependencies, ephemeral files with auto-cleanup
- **Multilingual** — French and English included, extensible via .po files

## Supported Asset Types

- Computer
- Monitor
- Peripheral
- Network Equipment
- Printer
- Phone
- **GLPI 11 custom assets** (*Setup → Asset definitions*): every active definition gets the tab and the massive action

## Label Format

Each label contains:

```
┌──────────────────────────────────────┐
│  ┌─────────┐  │  [LOGO]             │
│  │ QR CODE │  │  PC-BUREAU-DG       │
│  │         │  │  Computer           │
│  │         │  │  S/N: ABC123DEF456  │
│  └─────────┘  │  Inv: 2024-01-10   │
│               │  Chambon            │
│               │  Property of: XXX   │
└──────────────────────────────────────┘
```

| Tape size | Label dimensions | QR code | Best for |
|-----------|-----------------|---------|----------|
| 24mm | 70 × 24 mm | 13 mm | Brother 24 mm tape, compact labels |
| 25mm | 70 × 25 mm | 14 mm | Small devices, compact labels |
| 36mm | 80 × 36 mm | 15 mm | Standard use (default) |
| 50mm | 90 × 50 mm | 26 mm | Large labels, easy scanning |

> **Other label printers (e.g. Gainscha GP-1134T, thermal transfer, TSPL, 300 dpi).**
> Since 1.8.8 the *Print (browser)* button on the asset tab outputs each label as an exact-size page (300 dpi, 1:1), so any installed label printer driver works through the browser print dialog. Define a paper size equal to the label in the driver (e.g. 80 × 36 mm) and keep the scale at 100%. Server-side TSPL/raw output to a networked printer is not implemented yet.

## Screenshot

### Single item — "QR Label" tab on asset page
Open any Computer/Monitor/etc. → click the **QR Label** tab → choose options → Generate.

### Bulk generation — Massive Action
Select items in a list → Actions → **QR Code Label - Print QR labels** → configure → Generate.

### Configuration page
Setup → Plugins → QR Code Label (gear icon) → set defaults, upload logo.

## Installation

### GLPI Marketplace (recommended for GLPI Cloud)

1. Search for **QR Code Label** in the GLPI Marketplace (Setup → Plugins → Marketplace)
2. Click **Install**
3. Click **Enable**

### Manual installation (self-hosted)

1. Download the latest release from [Releases](https://github.com/tienou/glpi-qrcodelabel/releases)
2. Extract the `qrcodelabel/` folder into your GLPI `marketplace/` directory
3. Go to **Setup → Plugins** and click **Install** then **Enable**

## Configuration

After enabling the plugin:

1. **Grant rights** — go to **Administration → Profiles**, open a profile (e.g. *Super-Admin*, *Technician*), open the **QR Code Label** tab and enable *Generate QR labels* and/or *Manage configuration*. Users only see the menu once a right is granted.
2. Open the configuration screen — **Tools → QR Code Label** (or the gear icon in *Setup → Plugins*). Requires the *Manage configuration* right.
3. Configure global settings:
   - **Output format** — PDF (A4 sheet), PNG (Brother P-Touch Cube), or both
   - **Tape size, color mode, page size, orientation** — defaults for new print profiles
   - **Show inventory date / Show location** — toggle the optional label lines
   - **Owner text** — e.g. "Property of: My Company" (displayed on each label)
4. **Upload a company logo** (PNG/JPEG/GIF; rendered above the QR code, recolored to match the chosen color mode)
5. **Create print profiles** — each profile stores:
   - Tape size (24mm, 25mm, 36mm, 50mm)
   - Color mode (Black & White, Monochrome, Color, Inverse, Inverse Mono)
   - Show inventory date (Yes/No)
   - Page size (A4, A3, Letter, Legal)
   - Orientation (Portrait, Landscape)
   - Default flag

   Profiles are editable inline and one can be marked as default.

### Label content (configurable)

The right-hand column of a label is no longer fixed. The **Label content (right-hand column)** section of the configuration screen lists one line per field, in print order, each with its own formatting:

| Column | Meaning |
|---|---|
| **Field** | Which asset value to print (see list below) |
| **Prefix** | Literal text drawn before the value, e.g. `S/N: ` |
| **Font size (pt)** | Size at the 36 mm reference tape; other tape sizes scale proportionally |
| **Style** | Normal / Bold / Italic / Bold italic |
| **Text color** | Text · Secondary · Serial · Location · Footnote (colours follow the active color mode) |
| **Alignment** | Left / Center / Right |
| **Order** | ↑ / ↓ to move a line, × to delete it |

Available fields: asset name, asset type, asset sub-type, serial number, inventory number, location, manufacturer, model, status, user, group, supplier, entity, contact, contact phone, UUID, comment, creation date, last inventory date, warranty end, purchase date, ID, asset URL, and the global *Owner text*.

A field that does not exist on a given asset type is simply skipped, so one configuration can serve a mixed fleet. A live preview at the bottom of the section shows the resulting order, sizes and alignments.

Behaviour notes:

- Up to 12 lines. When a label is too small the generator first tightens the line spacing, then shrinks all fonts together (down to 60 %), then truncates over-long values with an ellipsis — nothing is silently dropped.
- *Show inventory date* and *Show location* only generate the **default** list; once a list is saved explicitly it is used as-is (*Restore default content* brings the defaults back).
- Chinese text uses the embedded Droid Sans Fallback face, which has no italic variant: *Italic* applies to Latin text only.
- The list is stored as JSON in `glpi_plugin_qrcodelabel_configs.label_fields`; an empty value means "use the built-in default layout", so upgrades keep the previous output.

## Usage

### Print a single label

1. Open any supported asset (Computer, Monitor, etc.)
2. Click the **QR Label** tab
3. Select a print profile and the number of copies (PDF)
4. Click **Generate** → a page with the download button(s) opens

### Print labels in bulk

1. Go to any asset list (e.g. Assets → Computers)
2. Select the items you want labels for
3. Click **Actions** → choose **QR Code Label - Print QR labels**
4. Select a print profile and the number of copies (PDF)
5. Click **Generate** → a page with the download button(s) opens (PDF sheet, single PNG, or a ZIP of PNGs depending on the output format)

## Technical Details

- **PDF engine**: GLPI's native TCPDF (`vendor/tecnickcom/tcpdf/`) — no external dependencies
- **QR rendering**: `Com\Tecnick\Barcode\Barcode` (`QRCODE,H`, GLPI 11) or `TCPDF2DBarcode` (`QRCODE,H`, GLPI 10), rendered as high-res PNG via GD (10px/module, 300 DPI)
- **File delivery**: Ephemeral session-bound token — each file can be downloaded once and is deleted after download (undownloaded files are purged after one hour)
- **GLPI 11 compatibility**: Respects Symfony's `LegacyFileLoadController` buffer (no `ob_end_clean`, no `exit`)
- **Database**: `glpi_plugin_qrcodelabel_configs` (global settings) + `glpi_plugin_qrcodelabel_printprofiles` (print profiles)
- **Rights**: `plugin_qrcodelabel_label` (CREATE) + `plugin_qrcodelabel_config` (UPDATE)
- **Security**: Input whitelist validation, logo upload verification (`getimagesize`), no raw POST to DB
- **PHP**: 7.4 – 8.4

## Known GLPI core behaviour: author shown on the plugin card

The card displayed in **Setup > Plugins** is rendered by `Glpi\Marketplace\View::installed()`, which
prefers the **official marketplace registry data** over the values stored locally:

```php
'authors' => $apidata['authors'] ?? [['id' => 'all', 'name' => $plugin['author'] ?? ""]],
```

As this fork keeps the upstream plugin key (`qrcodelabel`), the registry entry matches and its author
(upstream maintainer) is displayed instead of the local `author` declared in `setup.php`.
This is display-only and has no effect on functionality.

This deployment therefore applies a one-line core patch on both servers:

- File: `src/Glpi/Marketplace/View.php` (method `installed()`, key `'authors'`)
- Behaviour: local `glpi_plugins.author` takes precedence, registry data used only as fallback
- Backup created next to the file: `View.php.bak-before-author-patch`
- **Must be re-applied after every GLPI core upgrade** (upgrade overwrites the file).
  Re-apply with `tools/patch_mp_author.py` (idempotent; detects the `KISSWAM fork` marker).

## Changelog

### 1.8.12
- **New** — *Print in browser* massive action: select assets in a list (Computer, Monitor, …) → Actions → *QR Code Label - Print in browser* → pick the print profile and the copies → the browser print view opens with one page per asset (copies included), using the same 300 dpi 1:1 raster and the same rotation switcher as the asset tab. Batch printing no longer requires opening each asset.
- The action is accumulated in the session because GLPI calls `processMassiveActionsForOneItemtype()` once per selected item type inside a single request; rendering there would exit and drop every following type. `front/print.batch.php` renders the parked job once, re-checks READ on every id, and drops a job older than 30 minutes.
- The rotation buttons of a batch job re-run the same parked job at another angle, so the right raster orientation can be found without re-selecting the assets.
- No migration required for this release.

### 1.8.11
- **Fix** — a tape size could be selected but never stored: the save controller validated `tape_size` against a hardcoded `['24mm','25mm','36mm','50mm']`, so the `90 × 40 mm` preset added in 1.8.9 was silently rewritten as `36 mm` on every save. The whitelist now comes from `Label::getTapeSizeKeys()` — the renderer's own list — so a preset can no longer be forgotten in the controller.
- **Fix** — a dropdown missing from the POST keeps the stored value instead of falling back to the default (the same mechanism that used to drop *Output format*). The print-profile row's tape is also persisted when the label-content editor saves, so changing the dropdown and then clicking *Save label content* no longer discards the choice.
- The configuration preview box follows the tape actually in use (90 × 40 mm instead of a fixed 70 × 36 mm), including when the editor targets a print profile.
- No migration required for this release.

### 1.8.10
- **New `Print rotation` setting (0/90/180/270)** — thermal printer drivers decide the paper orientation themselves; the browser print dialog only proposes a size, so a 90 × 40 mm landscape raster sent to a driver whose media is defined the other way round is *clipped at the paper width* instead of being rotated. The print view now rotates the raster before sending it and swaps the `@page` box accordingly (90°/270° → 40 × 90 mm page).
- The print page carries a rotation switcher (0° / 90° / 180° / 270°) so the operator can find the angle the driver needs with one click, then store it in Configuration → Print rotation. PDF/PNG downloads are never rotated.

### 1.8.9
- **New tape preset** — `90 × 40 mm (GP-1134T)`: 90 mm wide, 40 mm high, 18 mm QR, 10 pt name; the left column fits 3 + 14.5 + 0.5 + 18 = 36 mm inside the 37 mm printable height.
- **Fix** — the print view emitted one extra blank page: the trailing break was cancelled with `.lblwrap:last-child`, but the auto-print `<script>` follows the last label, so the selector never matched and the `page-break-after` survived. Breaks are now declared *between* labels (`.lblwrap + .lblwrap`), so N copies produce exactly N pages (verified with a real renderer: 1 copy → 1 page, 2 copies → 2 pages).
- Page size now matches the label: a 1-copy job renders a 255.12 × 113.04 pt page, i.e. exactly 90 × 40 mm.

### 1.8.8
- **New** — *Print (browser)* button on the asset "QR Label" tab: opens a bare page holding the label PNGs at their exact tape size with an `@page` rule that matches it, and auto-opens the print dialog. The OS print dialog then drives any label printer driver at 300 dpi / 1:1 — including USB-connected thermal transfer printers (e.g. Gainscha GP-1134T, TSPL, 300 dpi) with no server access to the printer required.
- Driver prerequisite: define a paper size equal to the label (e.g. 80 × 36 mm) in the printer driver and keep the scale at 100% (no "fit to page"); the plugin prints one page per copy, so copies work directly.
- No migration required for this release.

### 1.8.7
- **Fix** — the air between two lines was sized per pair from the *following* line's font size, so on a mixed-size label (small metadata + a big name) the gap before the big name was much wider than the one below it — the block looked uneven even though the spacing factor was applied. All pairs now share one gap: the block keeps its historical total height, that height's air is spread equally, and *Line spacing* scales it. No migration needed; 1.00 still reproduces the previous total block height.
- The last-fit fallback compresses the air instead of letting the last line run past the bottom margin.

### 1.8.6
- **Fix** — the page-wide settings (notably *Output format*) were dropped whenever the label-content editor was pointed at a print profile: that section owns a hidden `lf_target` and the saver returned before writing the global row, so choosing *PNG* still produced a PDF sheet. The main Save button now always persists the print parameters and the output format, while the profile's own rows/spacing are never copied into the global columns.
- The Save button of a print profile row persists the global settings as well.
- **New** — `src/Fields.php` line values are unchanged; no migration required for this release.

### 1.8.5
- **New** — adjustable *Line spacing* (0.70 – 3.00, default 1.00) for the label text, editable next to the label content and stored per print profile (empty = inherit the global value). Raising it gives the lines more air — the generator then shrinks the fonts so everything still fits; lowering it packs the lines tighter. 1.00 reproduces the previous layout exactly.
- The configuration preview follows the spacing value in real time.

### 1.8.4
- **Fix** — lifecycle dates (Use date, Purchase date, Warranty end) are stored in `glpi_infocoms`, not on the asset table, so they were always empty on the label. They are now read from the financial record. Added *Order date* and *Delivery date* (same tab) as selectable fields.

### 1.8.3
- **New** — *Use date* field (`use_date`, the date shown in the asset *Management* tab) added to the selectable label fields, formatted DD/MM/YYYY like the other dates.

### 1.8.2
- **Fix** — printed text colors now match the preview: the *Black & White* mode is a grayscale rendering of the palette (main black, secondary #666, serial #333, footnote #999) instead of flattening every line to black. Use *Monochrome* for pure black/white. The preview also uses the color mode of the item being edited (global settings or the selected print profile), including inverse modes.

### 1.8.1
- **Fix** — the label-content editor gains its own *Save label content* button; the print-profile Save button now also persists the editor rows when the editor targets that profile (previously the label edits were silently dropped).

### 1.8.0
- **New** — per-profile label content: each print profile can store its own line list (label content follows the profile selected in the generate dialog). Profiles without their own copy inherit the global content. Edit via the *Edit target* selector in the label-content section.

### 1.7.3
- **New** — *Label generation time* field (`generated`): prints DD/MM/YYYY HH:MM of the moment the label batch was generated.

### 1.7.2
- **Fix** — the *Group* field printed nothing on GLPI 12: asset-group relations moved from a `groups_id` column to the `glpi_groups_items` table; both storage layouts are now supported, multiple groups are joined with a comma, and a *Technician group* field was added.

### 1.7.1
- **New** — fields created with the *Additional fields* (fields) plugin now appear in the label-content picker automatically (keys `af_c<container>_f<field>`). Text, number, date, yes-no and dropdown custom field types are supported; fields that do not apply to a given asset type are skipped at print time.

### 1.7.0
- **New** — configurable label content: pick any asset field, set order, font size, style, color and alignment per line, with a live preview and a *Restore default content* action (`src/Fields.php`, `glpi_plugin_qrcodelabel_configs.label_fields`).
- **New** — Simplified Chinese translation (`locales/zh_CN.po` / `.po`→`.mo`).
- Layout engine rewritten as a single vertical flow, so lines are no longer grouped into a fixed top block and bottom block.

### 1.6.1
- **Fix** — Chinese characters rendered as empty boxes: bundled Droid Sans Fallback, per-run font switching for mixed CJK/Latin text, and `K_ALLOWED_PATHS` so the TCPDF 12 sandbox can read the imported font definition.

### 1.5.0
- **Fix (#4)** — HTTP 500 on every plugin page with GLPI 10 (`Class "Session" not found`): the `front/` scripts did not bootstrap GLPI 10 (GLPI 11 does it through its Symfony kernel).
- **Fix** — label generation always failed on GLPI 10 (`Com\Tecnick\Barcode\Barcode` is only bundled with GLPI 11): falls back to TCPDF's own QR encoder.
- **Fix (#3)** — the *QR Label* tab was never registered on asset forms since 1.2.0; *Generate* now opens a page that keeps the download buttons on screen (the link used to live in a notification that vanished after a few seconds); *Number of copies* is back (PDF).
- **Fix (#2)** — 24 mm (and 25 mm) labels now print every enabled field (inventory date, location, owner text, inventory number): the text block adapts its spacing/size and shortens long values with an ellipsis. Also fixes the location / owner text overlap on 36 mm.
- **New (#1)** — GLPI 11 custom assets: tab + massive action on every active asset definition.
- **Security** — labels can only be generated for items the user can read (entity check); purging a profile no longer wipes the plugin rights of every other profile; HTML escaping on the configuration page; uploaded logos are re-encoded as real PNG (a JPEG/GIF logo broke PDF generation).
- Massive action reports per-item results; menu and gear icon follow the plugin's *Manage configuration* right; missing translations added.

### 1.4.6
- Internal: migrated `$PLUGIN_HOOKS` registrations to the `\Glpi\Plugin\Hooks` class constants (GLPI 10/11 best practice). No behaviour change.

### 1.4.5
- **Security** — the label/logo download endpoint is now restricted to the plugin's own document folder and to image files only (no more arbitrary-file fallback).
- **Security** — the *Generate labels* massive action now enforces the `plugin_qrcodelabel_label` right.
- Configuration screens are gated on the plugin's own `plugin_qrcodelabel_config` right instead of the GLPI core *config* right, so a **Technician** profile can be allowed to manage settings without full setup rights.
- Intermediate QR/logo temp files are isolated per user (no cross-user cleanup races).

### 1.4.4
- **Fix** — the **QR Code Label** rights tab now appears on profile forms (*Administration → Profiles*), so admins can grant plugin access to any profile (Technician, etc.). Previously the tab was missing on every profile.

### 1.4.3
- Logo-above-QR layout; Brother tape tuning.

### 1.4.2
- Optional location display.

### 1.4.1
- Bundled Noto Sans font; removed the unused `printer_type` setting.

### 1.4.0
- Global output format (PDF / PNG / both); Brother tape tuning.

### 1.3.x
- PNG export for Brother P-Touch Cube (1.3.0); CSRF hotfix (1.3.1).

## Contributing

Contributions are welcome! Please open an issue or submit a pull request on [GitHub](https://github.com/tienou/glpi-qrcodelabel).

## License

[AGPL v3.0](LICENSE)

## Author

**Etienne Gaillard**
