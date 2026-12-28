<?php
/**
 * Visual Theme & Appearance Customizer Studio
 * Allows complete frontend design, typography, colors, backgrounds, and layout
 * customization directly from the backend admin panel without editing code.
 */
require_once __DIR__ . '/includes/header.php';

$message = '';
$message_type = 'success';

$presets = get_theme_presets();
$current_theme = get_theme_settings();

// Handle Form Submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $message = 'Security check failed. Please refresh and try again.';
        $message_type = 'error';
    } else {
        $action = sanitize($_POST['action'] ?? '');

        // ── 1. Apply Preset ─────────────────────────────
        if ($action === 'apply_preset') {
            $preset_key = sanitize($_POST['preset_key'] ?? '');
            if (isset($presets[$preset_key])) {
                $new_theme = $presets[$preset_key];
                $new_theme['preset'] = $preset_key;
                $new_theme['custom_css'] = $current_theme['custom_css'] ?? '';
                
                try {
                    $json_data = json_encode($new_theme, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                    $stmt = $pdo->prepare("UPDATE settings SET theme_settings = ?, updated_at = NOW() WHERE id = 1");
                    $stmt->execute([$json_data]);
                    $message = "Preset '{$new_theme['name']}' applied successfully! Frontend is now updated.";
                    $current_theme = $new_theme;
                } catch (\Exception $e) {
                    $message = 'Error applying preset: ' . $e->getMessage();
                    $message_type = 'error';
                }
            } else {
                $message = 'Invalid preset selected.';
                $message_type = 'error';
            }
        }

        // ── 2. Save Custom Theme ────────────────────────
        elseif ($action === 'save_theme') {
            $updated_theme = [
                'preset'          => sanitize($_POST['preset'] ?? 'custom'),
                'primary_color'   => sanitize($_POST['primary_color'] ?? '#d4af37'),
                'primary_hover'   => sanitize($_POST['primary_hover'] ?? '#f3d060'),
                'primary_deep'    => sanitize($_POST['primary_deep'] ?? '#b8960c'),
                'dark_bg'         => sanitize($_POST['dark_bg'] ?? '#07070a'),
                'dark_bg2'        => sanitize($_POST['dark_bg2'] ?? '#0c0c12'),
                'card_bg'         => sanitize($_POST['card_bg'] ?? '#0f0f16'),
                'card_bg2'        => sanitize($_POST['card_bg2'] ?? '#141420'),
                'input_bg'        => sanitize($_POST['input_bg'] ?? '#1a1a26'),
                'border_color'    => sanitize($_POST['border_color'] ?? 'rgba(212,175,55,0.15)'),
                'border_subtle'   => sanitize($_POST['border_subtle'] ?? 'rgba(255,255,255,0.06)'),
                'text_primary'    => sanitize($_POST['text_primary'] ?? '#f0ede8'),
                'text_secondary'  => sanitize($_POST['text_secondary'] ?? '#9a9690'),
                'text_muted'      => sanitize($_POST['text_muted'] ?? '#5a5760'),
                'font_heading'    => sanitize($_POST['font_heading'] ?? 'Cormorant Garamond'),
                'font_body'       => sanitize($_POST['font_body'] ?? 'DM Sans'),
                'font_accent'     => sanitize($_POST['font_accent'] ?? 'Cinzel'),
                'heading_weight'  => sanitize($_POST['heading_weight'] ?? '600'),
                'base_font_size'  => sanitize($_POST['base_font_size'] ?? '16px'),
                'heading_spacing' => sanitize($_POST['heading_spacing'] ?? '0.02em'),
                'card_radius'     => sanitize($_POST['card_radius'] ?? '16px'),
                'btn_radius'      => sanitize($_POST['btn_radius'] ?? '4px'),
                'container_max'   => sanitize($_POST['container_max'] ?? '1280px'),
                'custom_css'      => $_POST['custom_css'] ?? '',
            ];

            try {
                $json_data = json_encode($updated_theme, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                $stmt = $pdo->prepare("UPDATE settings SET theme_settings = ?, updated_at = NOW() WHERE id = 1");
                $stmt->execute([$json_data]);
                $message = 'Theme settings successfully saved! Frontend design has been updated.';
                $current_theme = $updated_theme;
            } catch (\Exception $e) {
                $message = 'Error saving theme: ' . $e->getMessage();
                $message_type = 'error';
            }
        }

        // ── 3. Reset to Defaults ────────────────────────
        elseif ($action === 'reset_theme') {
            $default_theme = get_default_theme_settings();
            try {
                $json_data = json_encode($default_theme, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
                $stmt = $pdo->prepare("UPDATE settings SET theme_settings = ?, updated_at = NOW() WHERE id = 1");
                $stmt->execute([$json_data]);
                $message = 'Theme reset to factory default (AURA Luxury Gold).';
                $current_theme = $default_theme;
            } catch (\Exception $e) {
                $message = 'Error resetting theme: ' . $e->getMessage();
                $message_type = 'error';
            }
        }
    }
}

// Available Google Fonts Library
$available_heading_fonts = [
    'Cormorant Garamond' => 'Cormorant Garamond (Signature Haute Horlogerie Serif)',
    'Playfair Display'   => 'Playfair Display (Classic Editorial High-Contrast Serif)',
    'Cinzel'             => 'Cinzel (Imperial Roman Classical Architectural)',
    'Prata'              => 'Prata (Sophisticated Parisian Elegance Serif)',
    'Bodoni Moda'        => 'Bodoni Moda (Vogue-Style Fashion Luxury Display)',
    'Marcellus'          => 'Marcellus (Refined Roman Heritage Clean Display)',
    'Syne'               => 'Syne (Avant-Garde High-Tech Luxury Sans)',
    'Montserrat'        => 'Montserrat (Clean Swiss Geometric Modern Sans)',
    'Lora'               => 'Lora (Contemporary Calligraphic Literary Serif)',
];

$available_body_fonts = [
    'DM Sans'            => 'DM Sans (Minimalist Geometric Clean — Default)',
    'Inter'              => 'Inter (Ultra-Legible Silicon-Valley Tech Sans)',
    'Plus Jakarta Sans'  => 'Plus Jakarta Sans (Modern Premium Editorial Sans)',
    'Outfit'             => 'Outfit (Friendly High-End Contemporary Sans)',
    'Poppins'            => 'Poppins (Balanced Geometric Clean Sans)',
    'Roboto'             => 'Roboto (Classic Neutral Functional Sans)',
    'Lato'               => 'Lato (Warm Humanist Proportional Sans)',
    'Raleway'            => 'Raleway (Elegant Thin-Stroke Modern Sans)',
];

$available_accent_fonts = [
    'Cinzel'             => 'Cinzel (Imperial Monumental Roman)',
    'Cormorant Garamond' => 'Cormorant Garamond (Italic Flair Serif)',
    'Montserrat'        => 'Montserrat (Caps All-Rounder Sans)',
    'Marcellus'          => 'Marcellus (Noble Classical Capital)',
    'DM Sans'            => 'DM Sans (Clean Subtitle Modern)',
];
?>

<div class="table-title-bar" style="margin-bottom:24px; flex-wrap:wrap; gap:16px;">
    <div>
        <h2 style="display:flex; align-items:center; gap:10px; margin:0 0 6px;">
            <i class="fa-solid fa-palette" style="color:var(--gold);"></i> Frontend Theme & Appearance Studio
        </h2>
        <p style="margin:0; font-size:0.83rem; color:var(--text-secondary);">
            Customize the frontend's fonts, colors, text styles, backgrounds, and full design system without editing any code.
        </p>
    </div>
    <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap;">
        <a href="<?php echo BASE_URL; ?>index.php" target="_blank" class="admin-btn" style="background:rgba(255,255,255,0.06); border:1px solid var(--border-color); color:var(--text-primary); text-decoration:none;">
            <i class="fa-solid fa-arrow-up-right-from-square"></i> View Store Live
        </a>
        <form method="POST" action="theme.php" style="margin:0;" onsubmit="return confirm('Reset all visual styles and colors back to factory defaults?');">
            <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
            <input type="hidden" name="action" value="reset_theme">
            <button type="submit" class="admin-btn" style="background:rgba(239,68,68,0.1); border:1px solid rgba(239,68,68,0.3); color:#ef4444;">
                <i class="fa-solid fa-rotate-left"></i> Reset Defaults
            </button>
        </form>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?php echo $message_type; ?>" style="margin-bottom:24px;">
        <i class="fa-solid <?php echo $message_type==='success'?'fa-circle-check':'fa-triangle-exclamation'; ?>"></i> <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- ─── 1. READY-TO-USE LUXURY PRESETS (1-CLICK APPLY) ────────────────── -->
<div class="admin-table-card" style="margin-bottom:28px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px; flex-wrap:wrap; gap:10px;">
        <h3 style="font-size:0.95rem; text-transform:uppercase; color:var(--gold); margin:0; letter-spacing:1px; display:flex; align-items:center; gap:8px;">
            <i class="fa-solid fa-wand-magic-sparkles"></i> 1-Click Design Presets
        </h3>
        <span style="font-size:0.75rem; color:var(--text-secondary);">Select a curated luxury aesthetic to transform the entire website instantly</span>
    </div>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:16px;">
        <?php foreach ($presets as $key => $p): 
            $isActive = ($current_theme['preset'] ?? '') === $key;
        ?>
            <div style="background:<?php echo $p['dark_bg']; ?>; border:2px solid <?php echo $isActive ? $p['primary_color'] : 'rgba(255,255,255,0.08)'; ?>; border-radius:12px; padding:18px; display:flex; flex-direction:column; justify-content:space-between; transition:all 0.25s ease; position:relative; box-shadow:<?php echo $isActive ? '0 0 20px ' . hex_to_rgba($p['primary_color'], 0.3) : 'none'; ?>;">
                <?php if ($isActive): ?>
                    <span style="position:absolute; top:10px; right:10px; background:<?php echo $p['primary_color']; ?>; color:#000; font-size:0.65rem; font-weight:800; padding:2px 8px; border-radius:12px; text-transform:uppercase; letter-spacing:1px;">
                        Active
                    </span>
                <?php endif; ?>
                <div>
                    <!-- Color Swatches Bar -->
                    <div style="display:flex; gap:6px; margin-bottom:14px;">
                        <span style="width:24px; height:24px; border-radius:50%; background:<?php echo $p['primary_color']; ?>; border:1px solid rgba(255,255,255,0.2);" title="Primary Accent"></span>
                        <span style="width:24px; height:24px; border-radius:50%; background:<?php echo $p['card_bg']; ?>; border:1px solid rgba(255,255,255,0.2);" title="Card Background"></span>
                        <span style="width:24px; height:24px; border-radius:50%; background:<?php echo $p['text_primary']; ?>; border:1px solid rgba(0,0,0,0.2);" title="Text Primary"></span>
                    </div>

                    <h4 style="font-size:0.92rem; color:<?php echo $p['text_primary']; ?>; margin:0 0 6px; font-family:'<?php echo $p['font_heading']; ?>', serif;">
                        <?php echo htmlspecialchars($p['name']); ?>
                    </h4>
                    <p style="font-size:0.75rem; color:<?php echo $p['text_secondary']; ?>; margin:0 0 16px; line-height:1.4;">
                        <?php echo htmlspecialchars($p['description']); ?>
                    </p>
                </div>

                <div style="display:flex; gap:8px;">
                    <form method="POST" action="theme.php" style="margin:0; width:100%;">
                        <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
                        <input type="hidden" name="action" value="apply_preset">
                        <input type="hidden" name="preset_key" value="<?php echo $key; ?>">
                        <button type="submit" class="admin-btn" style="width:100%; justify-content:center; padding:8px 12px; font-size:0.75rem; background:<?php echo $p['primary_color']; ?>; color:#000; border:none; font-weight:700;">
                            Apply Preset
                        </button>
                    </form>
                    <button type="button" onclick="previewPreset(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>)" class="admin-btn" style="padding:8px 10px; font-size:0.75rem; background:rgba(255,255,255,0.06); border:1px solid rgba(255,255,255,0.15); color:<?php echo $p['text_primary']; ?>;" title="Preview in sandbox without saving">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- ─── 2. MAIN CUSTOMIZER STUDIO & LIVE PREVIEW ────────────────────── -->
<form method="POST" action="theme.php" id="themeCustomizerForm">
    <input type="hidden" name="csrf_token" value="<?php echo generate_csrf_token(); ?>">
    <input type="hidden" name="action" value="save_theme">
    <input type="hidden" name="preset" id="current_preset_input" value="<?php echo htmlspecialchars($current_theme['preset'] ?? 'custom'); ?>">

    <div style="display:grid; grid-template-columns: 1fr 420px; gap:28px; align-items:start;">

        <!-- LEFT COLUMN: CONTROLS ACCORDIONS / CARDS -->
        <div>

            <!-- TAB / SECTION 1: TYPOGRAPHY & TEXT STYLES -->
            <div class="admin-table-card" style="margin-bottom:24px;">
                <h3 style="font-size:0.92rem; text-transform:uppercase; color:var(--gold); border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:20px; letter-spacing:1px; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-font"></i> Typography & Text Styles
                </h3>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:18px;">
                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Heading Font Family</label>
                        <select name="font_heading" id="input_font_heading" class="admin-input-style" onchange="updateLivePreview()">
                            <?php foreach ($available_heading_fonts as $font => $label): ?>
                                <option value="<?php echo $font; ?>" <?php echo ($current_theme['font_heading'] ?? '') === $font ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Body Text Font Family</label>
                        <select name="font_body" id="input_font_body" class="admin-input-style" onchange="updateLivePreview()">
                            <?php foreach ($available_body_fonts as $font => $label): ?>
                                <option value="<?php echo $font; ?>" <?php echo ($current_theme['font_body'] ?? '') === $font ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px;">
                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Accent / Tagline Font</label>
                        <select name="font_accent" id="input_font_accent" class="admin-input-style" onchange="updateLivePreview()">
                            <?php foreach ($available_accent_fonts as $font => $label): ?>
                                <option value="<?php echo $font; ?>" <?php echo ($current_theme['font_accent'] ?? '') === $font ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Heading Weight</label>
                        <select name="heading_weight" id="input_heading_weight" class="admin-input-style" onchange="updateLivePreview()">
                            <?php foreach (['300'=>'300 — Light', '400'=>'400 — Regular', '500'=>'500 — Medium', '600'=>'600 — Semi-Bold', '700'=>'700 — Bold', '800'=>'800 — Extra Bold'] as $w => $wl): ?>
                                <option value="<?php echo $w; ?>" <?php echo ($current_theme['heading_weight'] ?? '600') === $w ? 'selected' : ''; ?>>
                                    <?php echo $wl; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Base Root Font Size</label>
                        <select name="base_font_size" id="input_base_font_size" class="admin-input-style" onchange="updateLivePreview()">
                            <?php foreach (['14px'=>'14px (Compact)', '15px'=>'15px (Refined)', '16px'=>'16px (Standard Default)', '17px'=>'17px (Spacious)', '18px'=>'18px (Large Accessible)'] as $s => $sl): ?>
                                <option value="<?php echo $s; ?>" <?php echo ($current_theme['base_font_size'] ?? '16px') === $s ? 'selected' : ''; ?>>
                                    <?php echo $sl; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-group" style="margin-top:14px;">
                    <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Heading Letter Spacing</label>
                    <select name="heading_spacing" id="input_heading_spacing" class="admin-input-style" onchange="updateLivePreview()">
                        <?php foreach (['normal'=>'Normal (0)', '0.01em'=>'0.01em Subtle', '0.02em'=>'0.02em Luxury Spread (Default)', '0.04em'=>'0.04em Editorial Wide', '0.08em'=>'0.08em Cinematic Wide'] as $ls => $lsl): ?>
                            <option value="<?php echo $ls; ?>" <?php echo ($current_theme['heading_spacing'] ?? '0.02em') === $ls ? 'selected' : ''; ?>>
                                <?php echo $lsl; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <!-- TAB / SECTION 2: BRAND COLORS & CONTRASTS -->
            <div class="admin-table-card" style="margin-bottom:24px;">
                <h3 style="font-size:0.92rem; text-transform:uppercase; color:var(--gold); border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:20px; letter-spacing:1px; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-droplet"></i> Color Palette & Contrast
                </h3>

                <!-- Primary Brand Accents -->
                <h4 style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1.5px; color:var(--text-muted); margin-bottom:14px;">
                    1. Brand Accent Colors (Gold / Primary)
                </h4>
                <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:16px; margin-bottom:24px;">
                    <?php
                    $accent_fields = [
                        ['id'=>'primary_color', 'label'=>'Primary Accent', 'default'=>'#d4af37'],
                        ['id'=>'primary_hover', 'label'=>'Accent Hover', 'default'=>'#f3d060'],
                        ['id'=>'primary_deep',  'label'=>'Accent Deep / Active', 'default'=>'#b8960c'],
                    ];
                    foreach ($accent_fields as $af):
                        $val = $current_theme[$af['id']] ?? $af['default'];
                    ?>
                        <div>
                            <label style="font-size:0.72rem; text-transform:uppercase; color:var(--text-secondary); display:block; margin-bottom:6px;"><?php echo $af['label']; ?></label>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <input type="color" id="picker_<?php echo $af['id']; ?>" value="<?php echo $val; ?>" oninput="syncColorInput('<?php echo $af['id']; ?>', this.value)" style="width:42px; height:40px; border-radius:8px; border:1px solid var(--border-color); background:transparent; cursor:pointer; padding:2px;">
                                <input type="text" name="<?php echo $af['id']; ?>" id="input_<?php echo $af['id']; ?>" value="<?php echo $val; ?>" oninput="syncColorPicker('<?php echo $af['id']; ?>', this.value)" class="admin-input-style" style="flex:1;">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Background Surfaces -->
                <h4 style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1.5px; color:var(--text-muted); margin-bottom:14px;">
                    2. Background Surfaces & Containers
                </h4>
                <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:16px; margin-bottom:24px;">
                    <?php
                    $bg_fields = [
                        ['id'=>'dark_bg',    'label'=>'Page Main Background', 'default'=>'#07070a'],
                        ['id'=>'dark_bg2',   'label'=>'Secondary Background', 'default'=>'#0c0c12'],
                        ['id'=>'card_bg',    'label'=>'Card / Container Surface', 'default'=>'#0f0f16'],
                        ['id'=>'card_bg2',   'label'=>'Elevated Card Surface', 'default'=>'#141420'],
                        ['id'=>'input_bg',   'label'=>'Input Field Background', 'default'=>'#1a1a26'],
                    ];
                    foreach ($bg_fields as $bf):
                        $val = $current_theme[$bf['id']] ?? $bf['default'];
                    ?>
                        <div>
                            <label style="font-size:0.72rem; text-transform:uppercase; color:var(--text-secondary); display:block; margin-bottom:6px;"><?php echo $bf['label']; ?></label>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <input type="color" id="picker_<?php echo $bf['id']; ?>" value="<?php echo $val; ?>" oninput="syncColorInput('<?php echo $bf['id']; ?>', this.value)" style="width:42px; height:40px; border-radius:8px; border:1px solid var(--border-color); background:transparent; cursor:pointer; padding:2px;">
                                <input type="text" name="<?php echo $bf['id']; ?>" id="input_<?php echo $bf['id']; ?>" value="<?php echo $val; ?>" oninput="syncColorPicker('<?php echo $bf['id']; ?>', this.value)" class="admin-input-style" style="flex:1;">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Text & Typography Colors -->
                <h4 style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1.5px; color:var(--text-muted); margin-bottom:14px;">
                    3. Text & Typography Colors
                </h4>
                <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:16px; margin-bottom:24px;">
                    <?php
                    $text_fields = [
                        ['id'=>'text_primary',   'label'=>'Primary Text (Headings/Body)', 'default'=>'#f0ede8'],
                        ['id'=>'text_secondary', 'label'=>'Secondary Text (Subtitles)', 'default'=>'#9a9690'],
                        ['id'=>'text_muted',     'label'=>'Muted Text (Meta Info)', 'default'=>'#5a5760'],
                    ];
                    foreach ($text_fields as $tf):
                        $val = $current_theme[$tf['id']] ?? $tf['default'];
                    ?>
                        <div>
                            <label style="font-size:0.72rem; text-transform:uppercase; color:var(--text-secondary); display:block; margin-bottom:6px;"><?php echo $tf['label']; ?></label>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <input type="color" id="picker_<?php echo $tf['id']; ?>" value="<?php echo $val; ?>" oninput="syncColorInput('<?php echo $tf['id']; ?>', this.value)" style="width:42px; height:40px; border-radius:8px; border:1px solid var(--border-color); background:transparent; cursor:pointer; padding:2px;">
                                <input type="text" name="<?php echo $tf['id']; ?>" id="input_<?php echo $tf['id']; ?>" value="<?php echo $val; ?>" oninput="syncColorPicker('<?php echo $tf['id']; ?>', this.value)" class="admin-input-style" style="flex:1;">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Borders & Dividers -->
                <h4 style="font-size:0.75rem; text-transform:uppercase; letter-spacing:1.5px; color:var(--text-muted); margin-bottom:14px;">
                    4. Borders & Dividers
                </h4>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                    <div>
                        <label style="font-size:0.72rem; text-transform:uppercase; color:var(--text-secondary); display:block; margin-bottom:6px;">Card & Element Border Color</label>
                        <input type="text" name="border_color" id="input_border_color" value="<?php echo htmlspecialchars($current_theme['border_color'] ?? 'rgba(212,175,55,0.15)'); ?>" oninput="updateLivePreview()" class="admin-input-style">
                        <small style="color:var(--text-muted); font-size:0.7rem; margin-top:4px; display:block;">Supports RGBA or HEX (e.g. rgba(212,175,55,0.15) or #333333)</small>
                    </div>
                    <div>
                        <label style="font-size:0.72rem; text-transform:uppercase; color:var(--text-secondary); display:block; margin-bottom:6px;">Subtle Divider Color</label>
                        <input type="text" name="border_subtle" id="input_border_subtle" value="<?php echo htmlspecialchars($current_theme['border_subtle'] ?? 'rgba(255,255,255,0.06)'); ?>" oninput="updateLivePreview()" class="admin-input-style">
                        <small style="color:var(--text-muted); font-size:0.7rem; margin-top:4px; display:block;">Supports RGBA or HEX (e.g. rgba(255,255,255,0.06))</small>
                    </div>
                </div>
            </div>

            <!-- TAB / SECTION 3: COMPONENT GEOMETRY & SHAPES -->
            <div class="admin-table-card" style="margin-bottom:24px;">
                <h3 style="font-size:0.92rem; text-transform:uppercase; color:var(--gold); border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:20px; letter-spacing:1px; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-shapes"></i> Component Geometry & Corner Radii
                </h3>

                <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:16px;">
                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Card Corner Radius</label>
                        <select name="card_radius" id="input_card_radius" class="admin-input-style" onchange="updateLivePreview()">
                            <?php foreach (['0px'=>'0px — Sharp Architectural', '4px'=>'4px — Subtle Tailored', '8px'=>'8px — Soft Rounded', '12px'=>'12px — Modern Smooth', '16px'=>'16px — Standard Default', '24px'=>'24px — Ultra Curved'] as $cr => $crl): ?>
                                <option value="<?php echo $cr; ?>" <?php echo ($current_theme['card_radius'] ?? '16px') === $cr ? 'selected' : ''; ?>>
                                    <?php echo $crl; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Button Corner Radius</label>
                        <select name="btn_radius" id="input_btn_radius" class="admin-input-style" onchange="updateLivePreview()">
                            <?php foreach (['0px'=>'0px — Sharp Luxury Edge', '4px'=>'4px — Tailored Minimal (Default)', '8px'=>'8px — Soft Rounded', '12px'=>'12px — Modern Rounded', '999px'=>'999px — Full Pill Button'] as $br => $brl): ?>
                                <option value="<?php echo $br; ?>" <?php echo ($current_theme['btn_radius'] ?? '4px') === $br ? 'selected' : ''; ?>>
                                    <?php echo $brl; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label style="font-size:0.78rem; text-transform:uppercase; color:var(--text-secondary); margin-bottom:6px; display:block;">Max Container Width</label>
                        <select name="container_max" id="input_container_max" class="admin-input-style">
                            <?php foreach (['1140px'=>'1140px — Narrow Compact', '1200px'=>'1200px — Classic Balanced', '1280px'=>'1280px — Standard (Default)', '1360px'=>'1360px — Wide Luxury', '1440px'=>'1440px — Ultra Wide Desktop', '1600px'=>'1600px — Panoramic Expanded'] as $cm => $cml): ?>
                                <option value="<?php echo $cm; ?>" <?php echo ($current_theme['container_max'] ?? '1280px') === $cm ? 'selected' : ''; ?>>
                                    <?php echo $cml; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- TAB / SECTION 4: CUSTOM CSS INJECTION -->
            <div class="admin-table-card">
                <h3 style="font-size:0.92rem; text-transform:uppercase; color:var(--gold); border-bottom:1px solid var(--border-color); padding-bottom:12px; margin-bottom:14px; letter-spacing:1px; display:flex; align-items:center; gap:8px;">
                    <i class="fa-solid fa-code"></i> Custom CSS Code Injection
                </h3>
                <p style="font-size:0.78rem; color:var(--text-secondary); margin-bottom:12px;">
                    Inject custom CSS rules directly onto every page of the website without editing core stylesheet files.
                </p>
                <textarea name="custom_css" id="input_custom_css" rows="6" class="admin-input-style" style="font-family:'Courier New', monospace; font-size:0.82rem; line-height:1.5; color:#a5f3fc; background:#0b0d12;" placeholder="/* Example: .hero-title { text-transform: uppercase; } */"><?php echo htmlspecialchars($current_theme['custom_css'] ?? ''); ?></textarea>
            </div>

            <!-- Save Action Button -->
            <div style="margin-top:24px;">
                <button type="submit" class="admin-btn" style="width:100%; padding:16px; font-size:1rem; font-weight:700; display:flex; align-items:center; justify-content:center; gap:10px;">
                    <i class="fa-solid fa-floppy-disk"></i> Save & Apply Frontend Design Changes
                </button>
            </div>

        </div>

        <!-- RIGHT COLUMN: STICKY INTERACTIVE REAL-TIME LIVE PREVIEW -->
        <div style="position:sticky; top:24px;">
            <div class="admin-table-card" style="padding:0; overflow:hidden; border:1px solid var(--border-color);">
                <div style="background:rgba(212,175,55,0.06); border-bottom:1px solid var(--border-color); padding:14px 20px; display:flex; align-items:center; justify-content:space-between;">
                    <span style="font-size:0.78rem; font-weight:700; text-transform:uppercase; letter-spacing:1px; color:var(--gold); display:flex; align-items:center; gap:8px;">
                        <i class="fa-solid fa-eye"></i> Real-Time Live Preview
                    </span>
                    <span style="font-size:0.65rem; background:rgba(16,185,129,0.15); color:#10b981; border:1px solid rgba(16,185,129,0.3); padding:2px 8px; border-radius:10px; font-weight:700; text-transform:uppercase;">
                        Dynamic Sandbox
                    </span>
                </div>

                <!-- Preview Sandbox Canvas -->
                <div id="livePreviewContainer" style="padding:24px; transition:all 0.3s ease;">
                    
                    <!-- Eyebrow Tag -->
                    <div id="prevEyebrow" style="font-size:0.65rem; letter-spacing:4px; text-transform:uppercase; margin-bottom:8px; display:inline-block; font-weight:700;">
                        ★ Bespoke Atelier
                    </div>

                    <!-- Heading -->
                    <h3 id="prevHeading" style="font-size:1.6rem; margin:0 0 10px; line-height:1.2;">
                        The Imperial <em>Collection</em>
                    </h3>

                    <!-- Body paragraph -->
                    <p id="prevBody" style="font-size:0.83rem; line-height:1.6; margin:0 0 20px;">
                        Crafted for connoisseurs of timeless precision, uncompromising craftsmanship, and bespoke luxury.
                    </p>

                    <!-- Interactive Buttons Sample -->
                    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:24px;">
                        <button type="button" id="prevBtnSolid" style="padding:10px 20px; font-size:0.72rem; font-weight:700; text-transform:uppercase; letter-spacing:1.5px; border:none; cursor:pointer;">
                            Discover Piece
                        </button>
                        <button type="button" id="prevBtnGhost" style="padding:10px 20px; font-size:0.72rem; font-weight:600; text-transform:uppercase; letter-spacing:1.5px; cursor:pointer;">
                            Explore Catalog
                        </button>
                    </div>

                    <!-- Mock Product Card -->
                    <div id="prevCard" style="border-width:1px; border-style:solid; padding:16px; margin-bottom:20px; transition:all 0.3s ease;">
                        <div style="height:120px; border-radius:8px; overflow:hidden; margin-bottom:12px; background:#000; position:relative;">
                            <img src="<?php echo BASE_URL; ?>assets/images/brand_story.jpg" alt="" style="width:100%; height:100%; object-fit:cover; opacity:0.85;" onerror="this.src='<?php echo BASE_URL; ?>assets/images/hero_fallback.jpg'">
                            <span id="prevBadge" style="position:absolute; top:8px; left:8px; font-size:0.62rem; font-weight:700; padding:2px 8px; text-transform:uppercase; letter-spacing:1px; border-radius:4px;">
                                New Arrival
                            </span>
                        </div>
                        <div id="prevCardCategory" style="font-size:0.65rem; text-transform:uppercase; letter-spacing:1.5px; margin-bottom:3px;">Timepieces</div>
                        <h4 id="prevCardTitle" style="font-size:1rem; margin:0 0 6px;">Tourbillon Chronograph</h4>
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span id="prevCardPrice" style="font-size:1.05rem; font-weight:700;">Rs 145,000</span>
                            <span id="prevCardStars" style="font-size:0.75rem;">
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star"></i>
                                <i class="fa-solid fa-star-half-stroke"></i>
                            </span>
                        </div>
                    </div>

                    <!-- Form Input Preview -->
                    <div>
                        <label id="prevInputLabel" style="font-size:0.7rem; text-transform:uppercase; letter-spacing:1px; display:block; margin-bottom:4px;">Newsletter VIP Invitation</label>
                        <input type="text" id="prevInput" value="patron@auraluxury.com" readonly style="width:100%; padding:10px 14px; border-width:1px; border-style:solid; font-size:0.8rem; outline:none;">
                    </div>

                </div>
            </div>
        </div>

    </div>
</form>

<style>
.admin-input-style {
    width: 100%;
    background: var(--input-bg);
    border: 1px solid var(--border-color);
    color: var(--text-primary);
    padding: 10px 14px;
    border-radius: 8px;
    font-size: 0.83rem;
    font-family: inherit;
    outline: none;
    transition: border-color 0.2s;
    box-sizing: border-box;
}
.admin-input-style:focus {
    border-color: var(--gold);
}
</style>

<!-- ─── 3. REAL-TIME JAVASCRIPT LIVE PREVIEW ENGINE ────────────────────── -->
<script>
function syncColorInput(fieldId, val) {
    var txt = document.getElementById('input_' + fieldId);
    if (txt) txt.value = val;
    markPresetCustom();
    updateLivePreview();
}

function syncColorPicker(fieldId, val) {
    if (/^#[0-9A-Fa-f]{6}$/.test(val)) {
        var pkr = document.getElementById('picker_' + fieldId);
        if (pkr) pkr.value = val;
    }
    markPresetCustom();
    updateLivePreview();
}

function markPresetCustom() {
    var pInput = document.getElementById('current_preset_input');
    if (pInput) pInput.value = 'custom';
}

function previewPreset(p) {
    // Fill all form inputs
    if (p.primary_color) {
        document.getElementById('input_primary_color').value = p.primary_color;
        document.getElementById('picker_primary_color').value = p.primary_color;
    }
    if (p.primary_hover) {
        document.getElementById('input_primary_hover').value = p.primary_hover;
        document.getElementById('picker_primary_hover').value = p.primary_hover;
    }
    if (p.primary_deep) {
        document.getElementById('input_primary_deep').value = p.primary_deep;
        document.getElementById('picker_primary_deep').value = p.primary_deep;
    }
    if (p.dark_bg) {
        document.getElementById('input_dark_bg').value = p.dark_bg;
        document.getElementById('picker_dark_bg').value = p.dark_bg;
    }
    if (p.dark_bg2) {
        document.getElementById('input_dark_bg2').value = p.dark_bg2;
        document.getElementById('picker_dark_bg2').value = p.dark_bg2;
    }
    if (p.card_bg) {
        document.getElementById('input_card_bg').value = p.card_bg;
        document.getElementById('picker_card_bg').value = p.card_bg;
    }
    if (p.card_bg2) {
        document.getElementById('input_card_bg2').value = p.card_bg2;
        document.getElementById('picker_card_bg2').value = p.card_bg2;
    }
    if (p.input_bg) {
        document.getElementById('input_input_bg').value = p.input_bg;
        document.getElementById('picker_input_bg').value = p.input_bg;
    }
    if (p.text_primary) {
        document.getElementById('input_text_primary').value = p.text_primary;
        document.getElementById('picker_text_primary').value = p.text_primary;
    }
    if (p.text_secondary) {
        document.getElementById('input_text_secondary').value = p.text_secondary;
        document.getElementById('picker_text_secondary').value = p.text_secondary;
    }
    if (p.text_muted) {
        document.getElementById('input_text_muted').value = p.text_muted;
        document.getElementById('picker_text_muted').value = p.text_muted;
    }
    if (p.border_color) document.getElementById('input_border_color').value = p.border_color;
    if (p.border_subtle) document.getElementById('input_border_subtle').value = p.border_subtle;

    if (p.font_heading) document.getElementById('input_font_heading').value = p.font_heading;
    if (p.font_body) document.getElementById('input_font_body').value = p.font_body;
    if (p.font_accent) document.getElementById('input_font_accent').value = p.font_accent;

    if (p.card_radius) document.getElementById('input_card_radius').value = p.card_radius;
    if (p.btn_radius) document.getElementById('input_btn_radius').value = p.btn_radius;

    updateLivePreview();
}

function updateLivePreview() {
    var primary = document.getElementById('input_primary_color').value || '#d4af37';
    var primaryHover = document.getElementById('input_primary_hover').value || '#f3d060';
    var darkBg = document.getElementById('input_dark_bg').value || '#07070a';
    var darkBg2 = document.getElementById('input_dark_bg2').value || '#0c0c12';
    var cardBg = document.getElementById('input_card_bg').value || '#0f0f16';
    var inputBg = document.getElementById('input_input_bg').value || '#1a1a26';
    var textPrimary = document.getElementById('input_text_primary').value || '#f0ede8';
    var textSecondary = document.getElementById('input_text_secondary').value || '#9a9690';
    var textMuted = document.getElementById('input_text_muted').value || '#5a5760';
    var borderColor = document.getElementById('input_border_color').value || 'rgba(212,175,55,0.15)';

    var fontHeading = document.getElementById('input_font_heading').value || 'Cormorant Garamond';
    var fontBody = document.getElementById('input_font_body').value || 'DM Sans';
    var fontAccent = document.getElementById('input_font_accent').value || 'Cinzel';
    var headingWeight = document.getElementById('input_heading_weight').value || '600';
    var headingSpacing = document.getElementById('input_heading_spacing').value || '0.02em';

    var cardRadius = document.getElementById('input_card_radius').value || '16px';
    var btnRadius = document.getElementById('input_btn_radius').value || '4px';

    // Apply to sandbox container
    var box = document.getElementById('livePreviewContainer');
    box.style.background = darkBg;
    box.style.color = textPrimary;
    box.style.fontFamily = "'" + fontBody + "', sans-serif";

    // Eyebrow
    var eb = document.getElementById('prevEyebrow');
    eb.style.color = primary;
    eb.style.fontFamily = "'" + fontAccent + "', serif";

    // Heading
    var hd = document.getElementById('prevHeading');
    hd.style.color = textPrimary;
    hd.style.fontFamily = "'" + fontHeading + "', serif";
    hd.style.fontWeight = headingWeight;
    hd.style.letterSpacing = headingSpacing;
    var em = hd.querySelector('em');
    if (em) em.style.color = primary;

    // Body
    var bd = document.getElementById('prevBody');
    bd.style.color = textSecondary;

    // Solid Button
    var bs = document.getElementById('prevBtnSolid');
    bs.style.background = 'linear-gradient(135deg, ' + primary + ' 0%, ' + primaryHover + ' 100%)';
    bs.style.color = '#0a0800';
    bs.style.borderRadius = btnRadius;
    bs.style.boxShadow = '0 4px 15px ' + primary + '44';

    // Ghost Button
    var bg = document.getElementById('prevBtnGhost');
    bg.style.background = 'transparent';
    bg.style.color = primary;
    bg.style.borderColor = primary;
    bg.style.borderWidth = '1px';
    bg.style.borderStyle = 'solid';
    bg.style.borderRadius = btnRadius;

    // Card
    var cd = document.getElementById('prevCard');
    cd.style.background = cardBg;
    cd.style.borderColor = borderColor;
    cd.style.borderRadius = cardRadius;

    // Badge
    var bge = document.getElementById('prevBadge');
    bge.style.background = primary;
    bge.style.color = '#000';

    // Card text
    document.getElementById('prevCardCategory').style.color = primary;
    document.getElementById('prevCardTitle').style.color = textPrimary;
    document.getElementById('prevCardTitle').style.fontFamily = "'" + fontHeading + "', serif";
    document.getElementById('prevCardPrice').style.color = primary;
    document.getElementById('prevCardStars').style.color = primary;

    // Input
    document.getElementById('prevInputLabel').style.color = textSecondary;
    var inp = document.getElementById('prevInput');
    inp.style.background = inputBg;
    inp.style.color = textPrimary;
    inp.style.borderColor = borderColor;
    inp.style.borderRadius = btnRadius;
}

// Initialize on DOM ready
document.addEventListener('DOMContentLoaded', function() {
    updateLivePreview();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

