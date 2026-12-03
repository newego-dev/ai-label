<?php

declare(strict_types=1);

namespace NEWEGO\NeAiLabel\Tca;

use NEWEGO\NeAiLabel\Domain\AiLabelType;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

/**
 * Adds the AI label fields to a table.
 *
 * Call this from Configuration/TCA/Overrides/<table>.php of the extension that owns the
 * table, or of a sitepackage for tables from a third party extension:
 *
 *     AiLabelTca::addToTable('tx_myext_domain_model_post', 'after:headline');
 *
 * The columns are created by the TCA based schema management of TYPO3, no ext_tables.sql
 * entry is needed. Every table uses the same four field names, so one resolver covers
 * files, pages and records alike.
 */
final class AiLabelTca
{
    public const FIELD_LIST = 'tx_neailabel_type,tx_neailabel_style,tx_neailabel_transparent,tx_neailabel_text';

    private const LLL = 'LLL:EXT:ne_ai_label/Resources/Private/Language/Database.xlf:';

    /**
     * @param string $position where to put the fields, e.g. 'after:headline'. Empty puts
     *                         them into an own tab at the end of the form.
     * @param AiLabelType[]|null $types selectable labels, null offers all of them
     */
    public static function addToTable(string $table, string $position = '', ?array $types = null): void
    {
        if (!isset($GLOBALS['TCA'][$table])) {
            // Registering columns on a table that does not exist would produce a broken
            // TCA that is hard to trace back, so this stays silent but does nothing.
            return;
        }

        ExtensionManagementUtility::addTCAcolumns($table, self::columns($types));

        $fieldList = $position === ''
            ? '--div--;' . self::LLL . 'tabs.aiLabel,' . self::FIELD_LIST
            : self::FIELD_LIST;

        ExtensionManagementUtility::addToAllTCAtypes($table, $fieldList, '', $position);
    }

    /**
     * @param AiLabelType[]|null $types
     * @return array<string, array<string, mixed>>
     */
    public static function columns(?array $types = null): array
    {
        $items = [['label' => self::LLL . 'tx_neailabel_type.none', 'value' => '']];
        foreach ($types ?? AiLabelType::cases() as $type) {
            $items[] = [
                'label' => self::LLL . 'tx_neailabel_type.' . $type->value,
                'value' => $type->value,
            ];
        }

        return [
            // Whether and how AI was involved is a property of the content itself, not of
            // a translation, so the three icon fields are excluded from localisation to
            // keep the legally relevant marking identical in every language.
            'tx_neailabel_type' => [
                'exclude' => 1,
                'label' => self::LLL . 'tx_neailabel_type',
                'description' => self::LLL . 'tx_neailabel_type.description',
                'l10n_mode' => 'exclude',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => $items,
                    'default' => '',
                ],
            ],
            'tx_neailabel_style' => [
                'exclude' => 1,
                'label' => self::LLL . 'tx_neailabel_style',
                'l10n_mode' => 'exclude',
                'displayCond' => 'FIELD:tx_neailabel_type:REQ:true',
                'config' => [
                    'type' => 'select',
                    'renderType' => 'selectSingle',
                    'items' => [
                        ['label' => self::LLL . 'tx_neailabel_style.black', 'value' => 'black'],
                        ['label' => self::LLL . 'tx_neailabel_style.white', 'value' => 'white'],
                    ],
                    'default' => 'black',
                ],
            ],
            'tx_neailabel_transparent' => [
                'exclude' => 1,
                'label' => self::LLL . 'tx_neailabel_transparent',
                'l10n_mode' => 'exclude',
                'displayCond' => 'FIELD:tx_neailabel_type:REQ:true',
                'config' => [
                    'type' => 'check',
                    'renderType' => 'checkboxToggle',
                    'default' => 0,
                ],
            ],
            'tx_neailabel_text' => [
                'exclude' => 1,
                'label' => self::LLL . 'tx_neailabel_text',
                'description' => self::LLL . 'tx_neailabel_text.description',
                'displayCond' => 'FIELD:tx_neailabel_type:REQ:true',
                'config' => [
                    'type' => 'input',
                    'size' => 40,
                    'max' => 255,
                    'eval' => 'trim',
                ],
            ],
        ];
    }
}
