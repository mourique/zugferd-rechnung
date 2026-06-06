<?php

declare(strict_types=1);

/**
 * @var list<string> $errors
 * @var array<string, mixed> $values
 * @var int $maxUploadSizeBytes
 */

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function fieldValue(array $values, string $group, string $field): string
{
    $groupValues = is_array($values[$group] ?? null) ? $values[$group] : [];

    return e($groupValues[$field] ?? '');
}

function itemValue(array $item, string $field): string
{
    return e($item[$field] ?? '');
}

$items = is_array($values['items'] ?? null) && $values['items'] !== [] ? $values['items'] : [[]];
$unitLabels = [
    'C62' => 'Einheit (C62)',
    'H87' => 'Stueck (H87)',
    'HUR' => 'Stunde (HUR)',
    'DAY' => 'Tag (DAY)',
    'KGM' => 'Kilogramm (KGM)',
    'LTR' => 'Liter (LTR)',
];
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ZUGFeRD-Rechnung erstellen</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f6f7f9;
            --panel: #ffffff;
            --text: #18202a;
            --muted: #667085;
            --line: #d9dee7;
            --accent: #0f6b5f;
            --danger: #b42318;
            --focus: #7a5c00;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--bg);
            color: var(--text);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            font-size: 16px;
            line-height: 1.45;
        }

        main {
            width: 100%;
            max-width: none;
            margin: 0 auto;
            padding: 32px 20px 56px;
        }

        h1 {
            margin: 0 0 8px;
            font-size: 30px;
            line-height: 1.2;
        }

        h2 {
            margin: 0 0 16px;
            font-size: 20px;
        }

        p {
            margin: 0 0 20px;
            color: var(--muted);
        }

        form {
            display: grid;
            gap: 18px;
        }

        section,
        .notice,
        .errors {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 20px;
        }

        .errors {
            border-color: #f3b8b2;
            color: var(--danger);
        }

        .errors ul {
            margin: 0;
            padding-left: 20px;
        }

        .grid {
            display: grid;
            gap: 14px;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .grid.three {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        label {
            display: grid;
            gap: 6px;
            font-weight: 650;
        }

        label span {
            color: var(--muted);
            font-size: 13px;
            font-weight: 500;
        }

        input,
        select,
        textarea {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 6px;
            background: #fff;
            color: var(--text);
            font: inherit;
            min-height: 42px;
            padding: 9px 10px;
        }

        textarea {
            min-height: 84px;
            resize: vertical;
        }

        input:focus,
        select:focus,
        textarea:focus,
        button:focus {
            outline: 3px solid color-mix(in srgb, var(--focus), transparent 70%);
            outline-offset: 1px;
        }

        .party-sections {
            display: grid;
            gap: 18px;
        }

        .items {
            display: grid;
            gap: 16px;
        }

        .item {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 16px;
            background: #fbfcfe;
        }

        .item-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 14px;
        }

        .item-title {
            font-weight: 750;
        }

        .item-fields {
            display: grid;
            gap: 12px;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            align-items: start;
        }

        .actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            flex-wrap: wrap;
        }

        button {
            border: 1px solid var(--accent);
            border-radius: 6px;
            background: var(--accent);
            color: #fff;
            cursor: pointer;
            font: inherit;
            font-weight: 700;
            min-height: 42px;
            padding: 9px 14px;
        }

        button.secondary {
            background: #fff;
            color: var(--accent);
        }

        button.danger {
            border-color: #d92d20;
            background: #fff;
            color: #b42318;
        }

        .hint {
            margin: 8px 0 0;
            color: var(--muted);
            font-size: 14px;
        }

        @media (min-width: 1180px) {
            .party-sections {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                align-items: start;
            }

            .item-fields {
                grid-template-columns: minmax(220px, 2fr) minmax(130px, 0.8fr) minmax(110px, 0.7fr) minmax(150px, 1fr) minmax(130px, 0.8fr) minmax(260px, 2fr);
            }
        }

        @media (max-width: 760px) {
            main {
                padding: 22px 14px 40px;
            }

            .grid,
            .grid.three {
                grid-template-columns: 1fr;
            }

            h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
<main>
    <h1>ZUGFeRD-Rechnung erstellen</h1>
    <p>Vorhandene PDF-Rechnung hochladen, strukturierte Rechnungsdaten erfassen und ZUGFeRD-/Factur-X-PDF erzeugen.</p>

    <?php if ($errors !== []) : ?>
        <div class="errors" role="alert">
            <ul>
                <?php foreach ($errors as $error) : ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <section>
            <h2>PDF</h2>
            <label>
                PDF-Rechnung
                <input type="hidden" name="MAX_FILE_SIZE" value="<?= e((string) $maxUploadSizeBytes) ?>">
                <input type="file" name="invoice_pdf" accept="application/pdf,.pdf" data-zugferd-required>
                <span>Fuer ZUGFeRD-PDF erforderlich, fuer XRechnung-XML optional. Maximal <?= e(number_format($maxUploadSizeBytes / 1048576, 1, ',', '.')) ?> MB</span>
            </label>
        </section>

        <div class="party-sections">
            <section>
                <h2>Absender</h2>
                <div class="grid">
                    <label>Firmenname <input name="seller[company]" value="<?= fieldValue($values, 'seller', 'company') ?>" required></label>
                    <label>USt-IdNr. <input name="seller[vat_id]" value="<?= fieldValue($values, 'seller', 'vat_id') ?>"></label>
                    <label>Steuernummer <input name="seller[tax_number]" value="<?= fieldValue($values, 'seller', 'tax_number') ?>"><span>Fuer XRechnung erforderlich, falls keine USt-IdNr. angegeben ist.</span></label>
                    <label>Strasse <input name="seller[street]" value="<?= fieldValue($values, 'seller', 'street') ?>"></label>
                    <label>PLZ <input name="seller[postal_code]" value="<?= fieldValue($values, 'seller', 'postal_code') ?>" data-xrechnung-required></label>
                    <label>Ort <input name="seller[city]" value="<?= fieldValue($values, 'seller', 'city') ?>" data-xrechnung-required></label>
                    <label>Land <input name="seller[country]" value="<?= fieldValue($values, 'seller', 'country') ?>" maxlength="2" data-xrechnung-required></label>
                    <label>Kontakt <input name="seller[contact_name]" value="<?= fieldValue($values, 'seller', 'contact_name') ?>" data-xrechnung-required></label>
                    <label>Telefon <input type="tel" name="seller[phone]" value="<?= fieldValue($values, 'seller', 'phone') ?>" data-xrechnung-required></label>
                    <label>E-Mail <input type="email" name="seller[email]" value="<?= fieldValue($values, 'seller', 'email') ?>" data-xrechnung-required></label>
                    <label>IBAN <input name="seller[iban]" value="<?= fieldValue($values, 'seller', 'iban') ?>" data-xrechnung-required></label>
                    <label>BIC <input name="seller[bic]" value="<?= fieldValue($values, 'seller', 'bic') ?>"></label>
                </div>
            </section>

            <section>
                <h2>Kunde</h2>
                <div class="grid">
                    <label>Firmenname <input name="buyer[company]" value="<?= fieldValue($values, 'buyer', 'company') ?>" required></label>
                    <label>USt-IdNr. <input name="buyer[vat_id]" value="<?= fieldValue($values, 'buyer', 'vat_id') ?>"></label>
                    <label>Strasse <input name="buyer[street]" value="<?= fieldValue($values, 'buyer', 'street') ?>"></label>
                    <label>PLZ <input name="buyer[postal_code]" value="<?= fieldValue($values, 'buyer', 'postal_code') ?>" data-xrechnung-required></label>
                    <label>Ort <input name="buyer[city]" value="<?= fieldValue($values, 'buyer', 'city') ?>" data-xrechnung-required></label>
                    <label>Land <input name="buyer[country]" value="<?= fieldValue($values, 'buyer', 'country') ?>" maxlength="2" data-xrechnung-required></label>
                    <label>E-Mail / elektronische Adresse <input type="email" name="buyer[email]" value="<?= fieldValue($values, 'buyer', 'email') ?>" data-xrechnung-required><span>Wird in XRechnung als elektronische Adresse (BT-49) mit E-Mail-Schema ausgegeben.</span></label>
                </div>
            </section>
        </div>

        <section>
            <h2>Rechnung</h2>
            <div class="grid three">
                <label>Ausgabe
                    <select name="invoice[output_mode]" id="output-mode">
                        <option value="zugferd" <?= fieldValue($values, 'invoice', 'output_mode') === 'zugferd' ? 'selected' : '' ?>>ZUGFeRD-PDF + XML</option>
                        <option value="xrechnung" <?= fieldValue($values, 'invoice', 'output_mode') === 'xrechnung' ? 'selected' : '' ?>>XRechnung-XML</option>
                    </select>
                </label>
                <label>Rechnungsnummer <input name="invoice[number]" value="<?= fieldValue($values, 'invoice', 'number') ?>" required></label>
                <label>Buyer Reference / Leitweg-ID <input name="invoice[buyer_reference]" value="<?= fieldValue($values, 'invoice', 'buyer_reference') ?>" required><span>BT-10, in XRechnung fuer die Leitweg-ID verwenden.</span></label>
                <label>Rechnungsdatum <input type="date" name="invoice[invoice_date]" value="<?= fieldValue($values, 'invoice', 'invoice_date') ?>" required></label>
                <label>Leistungsdatum <input type="date" name="invoice[service_date]" value="<?= fieldValue($values, 'invoice', 'service_date') ?>"></label>
                <label>Zahlungsziel <input type="date" name="invoice[due_date]" value="<?= fieldValue($values, 'invoice', 'due_date') ?>" data-xrechnung-required></label>
                <label>Waehrung <input name="invoice[currency]" value="<?= fieldValue($values, 'invoice', 'currency') ?>" maxlength="3"></label>
            </div>
        </section>

        <section>
            <h2>Positionen</h2>
            <div class="items" id="items">
                <?php foreach ($items as $index => $item) : ?>
                    <?php $item = is_array($item) ? $item : []; ?>
                    <div class="item" data-item>
                        <div class="item-header">
                            <div class="item-title">Position <span data-position><?= e((string) ($index + 1)) ?></span></div>
                            <button class="danger" type="button" data-remove>Entfernen</button>
                        </div>
                        <div class="item-fields">
                            <label>Bezeichnung <input name="items[<?= e((string) $index) ?>][name]" value="<?= itemValue($item, 'name') ?>" required></label>
                            <label>Einheit
                                <select name="items[<?= e((string) $index) ?>][unit]">
                                    <?php foreach ($unitLabels as $unit => $label) : ?>
                                        <option value="<?= e($unit) ?>" <?= itemValue($item, 'unit') === $unit ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>Menge <input type="number" step="0.0001" min="0" name="items[<?= e((string) $index) ?>][quantity]" value="<?= itemValue($item, 'quantity') ?>" required></label>
                            <label>Einzelpreis netto <input type="number" step="0.01" min="0" name="items[<?= e((string) $index) ?>][unit_price]" value="<?= itemValue($item, 'unit_price') ?>" required></label>
                            <label>MwSt-Satz (%) <input type="number" step="0.01" min="0" name="items[<?= e((string) $index) ?>][vat_rate]" value="<?= itemValue($item, 'vat_rate') ?>" required></label>
                            <label>Beschreibung <textarea name="items[<?= e((string) $index) ?>][description]"><?= itemValue($item, 'description') ?></textarea></label>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="hint">Summen werden beim Erzeugen aus Menge, Netto-Einzelpreis und MwSt-Satz berechnet.</p>
            <div class="actions">
                <button class="secondary" type="button" id="add-item">Position hinzufuegen</button>
            </div>
        </section>

        <div class="actions">
            <button type="submit">Rechnung erzeugen</button>
        </div>
    </form>
</main>
<script>
const items = document.querySelector('#items');
const addButton = document.querySelector('#add-item');
const outputMode = document.querySelector('#output-mode');

function updateModeRequirements() {
    const isXrechnung = outputMode.value === 'xrechnung';
    document.querySelectorAll('[data-xrechnung-required]').forEach((field) => {
        field.required = isXrechnung;
    });
    document.querySelectorAll('[data-zugferd-required]').forEach((field) => {
        field.required = !isXrechnung;
    });
}

function renumberItems() {
    [...items.querySelectorAll('[data-item]')].forEach((item, index) => {
        item.querySelector('[data-position]').textContent = String(index + 1);
        item.querySelectorAll('input, select, textarea').forEach((field) => {
            field.name = field.name.replace(/items\[\d+]/, `items[${index}]`);
        });
        item.querySelector('[data-remove]').disabled = items.querySelectorAll('[data-item]').length === 1;
    });
}

addButton.addEventListener('click', () => {
    const clone = items.querySelector('[data-item]').cloneNode(true);
    clone.querySelectorAll('input, textarea').forEach((field) => {
        if (!field.name.includes('[quantity]')) {
            field.value = '';
        }
        if (field.name.includes('[quantity]')) {
            field.value = '1';
        }
        if (field.name.includes('[vat_rate]')) {
            field.value = '19';
        }
    });
    items.appendChild(clone);
    renumberItems();
});

items.addEventListener('click', (event) => {
    if (event.target.matches('[data-remove]') && items.querySelectorAll('[data-item]').length > 1) {
        event.target.closest('[data-item]').remove();
        renumberItems();
    }
});

outputMode.addEventListener('change', updateModeRequirements);
updateModeRequirements();
renumberItems();
</script>
</body>
</html>
