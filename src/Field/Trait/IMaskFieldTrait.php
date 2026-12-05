<?php

namespace App\Field\Trait;

/**
 * IMask options for `MaskField` (`data-imask-*`).
 *
 * Named presets cover prepare/commit (not arbitrary JS callbacks).
 * Not mapped: validate/format/parse functions, blocks, Function/Dynamic/Enum/Date masks.
 */
trait IMaskFieldTrait
{
    public const OPTION_PLUGIN = 'data-imask-field';

    public const OPTION_MASK_PATTERN = 'data-imask-pattern';
    public const OPTION_MASK_REGEX = 'data-imask-regex';
    public const OPTION_MASK_TYPE = 'data-imask-type';
    public const OPTION_MASK_LAZY = 'data-imask-lazy';
    public const OPTION_MASK_PLACEHOLDER = 'data-imask-placeholder';
    public const OPTION_MASK_DISPLAY_CHAR = 'data-imask-display-char';
    public const OPTION_MASK_OVERWRITE = 'data-imask-overwrite';
    public const OPTION_MASK_EAGER = 'data-imask-eager';
    public const OPTION_MASK_SKIP_INVALID = 'data-imask-skip-invalid';
    public const OPTION_MASK_AUTOFIX = 'data-imask-autofix';
    public const OPTION_MASK_UPPERCASE = 'data-imask-uppercase';
    public const OPTION_MASK_PREPARE = 'data-imask-prepare';
    public const OPTION_MASK_COMMIT = 'data-imask-commit';
    public const OPTION_MASK_UNMASK = 'data-imask-unmask';
    public const OPTION_MASK_DEFINITIONS = 'data-imask-definitions';
    public const OPTION_MASK_SCALE = 'data-imask-scale';
    public const OPTION_MASK_RADIX = 'data-imask-radix';
    public const OPTION_MASK_THOUSANDS_SEPARATOR = 'data-imask-thousands-separator';
    public const OPTION_MASK_PAD_FRACTIONAL_ZEROS = 'data-imask-pad-fractional-zeros';
    public const OPTION_MASK_NORMALIZE_ZEROS = 'data-imask-normalize-zeros';
    public const OPTION_MASK_MIN = 'data-imask-min';
    public const OPTION_MASK_MAX = 'data-imask-max';
    public const OPTION_MASK_MAP_TO_RADIX = 'data-imask-map-to-radix';

    /** types */
    public const MASK_TYPE_PATTERN = 'pattern';
    public const MASK_TYPE_NUMBER = 'number';

    /** overwrite */
    public const MASK_OVERWRITE_SHIFT = 'shift';

    /** eager */
    public const MASK_EAGER_APPEND = 'append';
    public const MASK_EAGER_REMOVE = 'remove';

    /** autofix */
    public const MASK_AUTOFIX_PAD = 'pad';

    /** prepare presets (`data-imask-prepare`, CSV) */
    public const PREPARE_UPPER = 'upper';
    public const PREPARE_LOWER = 'lower';
    public const PREPARE_TRIM = 'trim';
    public const PREPARE_STRIP_SPACES = 'strip-spaces';
    public const PREPARE_DIGITS_ONLY = 'digits-only';

    /** commit presets (`data-imask-commit`, CSV) */
    public const COMMIT_TRIM = 'trim';
    public const COMMIT_PAD = 'pad';

    /** Load IMask (`data-imask-field`). `false` keeps a plain text input. */
    public function enablePlugin(bool $enable = true): self
    {
        return $this->enableMappedPlugin('form-type-mask', self::OPTION_PLUGIN, $enable);
    }

    /**
     * @param string|list<string> $presets
     *
     * @return list<string>
     */
    private function normalizePresetList(string|array $presets): array
    {
        if (\is_array($presets)) {
            $list = $presets;
        } else {
            $list = preg_split('/\s*,\s*/', $presets);
            $list = false === $list ? [] : $list;
        }

        return array_values(array_unique(array_filter(array_map('strval', $list), static fn (string $p): bool => '' !== $p)));
    }

    /**
     * Mask kind. Pass `MASK_TYPE_NUMBER` or `MASK_TYPE_PATTERN` (`setPattern()` / `isRegex()`).
     *
     * @param self::MASK_TYPE_* $type
     */
    public function setMaskType(string $type): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_TYPE, $type);

        return $this;
    }

    /** Treat `setPattern()` as a RegExp source (`data-imask-regex`). */
    public function isRegex(bool $regex = true): self
    {
        return $this->setDataAttr(self::OPTION_MASK_REGEX, $regex);
    }

    /** IMask pattern or RegExp source (`data-imask-pattern`). Required unless type is number. */
    public function setPattern(string $pattern): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_PATTERN, $pattern);

        return $this;
    }

    /**
     * IMask `lazy`: when true, empty slots never show `placeholderChar` (only fixed mask chars appear as filled).
     * When omitted and a placeholder is set, defaults to `lazy: false` (guide always visible).
     */
    public function isLazy(bool $lazy = true): self
    {
        return $this->setDataAttr(self::OPTION_MASK_LAZY, $lazy);
    }

    /** Placeholder character (`data-imask-placeholder`). */
    public function setMaskPlaceholder(string $placeholder): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_PLACEHOLDER, $placeholder);

        return $this;
    }

    /** Display character for empty slots (`data-imask-display-char`). */
    public function setDisplayChar(string $displayChar): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_DISPLAY_CHAR, $displayChar);

        return $this;
    }

    /**
     * IMask `overwrite`. Pass `true`, `false`, or `MASK_OVERWRITE_SHIFT`.
     *
     * @param bool|self::MASK_OVERWRITE_* $overwrite
     */
    public function setOverwrite(bool|string $overwrite = true): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_OVERWRITE, is_bool($overwrite) ? json_encode($overwrite) : $overwrite);

        return $this;
    }

    /** Boolean shortcut for `setOverwrite(true|false)`. */
    public function isOverwrite(bool $overwrite = true): self
    {
        return $this->setOverwrite($overwrite);
    }

    /**
     * IMask `eager`. Pass `true`, `false`, `MASK_EAGER_APPEND`, or `MASK_EAGER_REMOVE`.
     *
     * @param bool|self::MASK_EAGER_* $eager
     */
    public function setEager(bool|string $eager = true): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_EAGER, is_bool($eager) ? json_encode($eager) : $eager);

        return $this;
    }

    /** Skip keystrokes that do not match the mask (`data-imask-skip-invalid`). */
    public function isSkipInvalid(bool $skip = true): self
    {
        return $this->setDataAttr(self::OPTION_MASK_SKIP_INVALID, $skip);
    }

    /**
     * IMask `autofix`. Pass `true`, `false`, or `MASK_AUTOFIX_PAD`.
     *
     * @param bool|self::MASK_AUTOFIX_* $autofix
     */
    public function setAutofix(bool|string $autofix = true): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_AUTOFIX, is_bool($autofix) ? json_encode($autofix) : $autofix);

        return $this;
    }

    /**
     * Named prepare presets (CSV). Applied before the mask accepts input.
     *
     * @param self::PREPARE_*|list<self::PREPARE_*> $prepare
     */
    public function setPrepare(string|array $prepare): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_PREPARE, implode(',', $this->normalizePresetList($prepare)));

        return $this;
    }

    /** Force typed letters to uppercase (`prepare` preset `upper`). */
    public function isUppercase(bool $uppercase = true): self
    {
        return $this->setDataAttr(self::OPTION_MASK_UPPERCASE, $uppercase);
    }

    /** Force typed letters to lowercase (`prepare` preset `lower`). */
    public function isLowercase(bool $lowercase = true): self
    {
        return $lowercase
            ? $this->setPrepare(self::PREPARE_LOWER)
            : $this;
    }

    /**
     * Named commit presets (CSV). Run when leaving the field.
     *
     * @param self::COMMIT_*|list<self::COMMIT_*> $commit
     */
    public function setCommit(string|array $commit): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_COMMIT, implode(',', $this->normalizePresetList($commit)));

        return $this;
    }

    /** On submit, post `unmaskedValue` (no fixed separators) instead of the display value. */
    public function isUnmask(bool $unmask = true): self
    {
        return $this->setDataAttr(self::OPTION_MASK_UNMASK, $unmask);
    }

    /**
     * Custom pattern definitions (`char` → RegExp source string).
     *
     * @param array<string, string>|null $definitions
     */
    public function setDefinitions(?array $definitions): self
    {
        return $this->setDataAttr(self::OPTION_MASK_DEFINITIONS, $definitions ?? []);
    }

    /** Fractional digits for Number mask (`data-imask-scale`). */
    public function setScale(int $scale): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_SCALE, $scale);

        return $this;
    }

    /** Decimal separator for Number mask (`data-imask-radix`). */
    public function setRadix(string $radix): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_RADIX, $radix);

        return $this;
    }

    /** Thousands separator for Number mask (`data-imask-thousands-separator`). */
    public function setThousandsSeparator(string $separator): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_THOUSANDS_SEPARATOR, $separator);

        return $this;
    }

    /** Pad fractional zeros to `scale` length. */
    public function isPadFractionalZeros(bool $pad = true): self
    {
        return $this->setDataAttr(self::OPTION_MASK_PAD_FRACTIONAL_ZEROS, $pad);
    }

    /** Normalize leading/trailing zeros on Number mask. */
    public function isNormalizeZeros(bool $normalize = true): self
    {
        return $this->setDataAttr(self::OPTION_MASK_NORMALIZE_ZEROS, $normalize);
    }

    /** Minimum numeric value (`data-imask-min`). */
    public function setMaskMin(int|float $min): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_MIN, $min);

        return $this;
    }

    /** Maximum numeric value (`data-imask-max`). */
    public function setMaskMax(int|float $max): self
    {
        $this->setHtmlAttribute(self::OPTION_MASK_MAX, $max);

        return $this;
    }

    /**
     * Extra characters treated as radix (`data-imask-map-to-radix`, JSON array).
     *
     * @param list<string>|null $mapToRadix
     */
    public function setMapToRadix(?array $mapToRadix): self
    {
        return $this->setDataAttr(self::OPTION_MASK_MAP_TO_RADIX, $mapToRadix ?? []);
    }
}
