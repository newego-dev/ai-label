<?php

declare(strict_types=1);

$finder = (new PhpCsFixer\Finder())
    ->in(__DIR__ . '/Classes')
    ->in(__DIR__ . '/Configuration')
    ->in(__DIR__ . '/Tests')
    ->append([__DIR__ . '/ext_localconf.php']);

return (new PhpCsFixer\Config())
    ->setFinder($finder)
    ->setRiskyAllowed(false)
    ->setIndent('    ')
    ->setLineEnding("\n")
    ->setRules([
        '@PER-CS3x0' => true,

        // Spacing
        'concat_space' => ['spacing' => 'one'],
        'cast_spaces' => ['space' => 'none'],
        'unary_operator_spaces' => true,
        'object_operator_without_whitespace' => true,
        'whitespace_after_comma_in_array' => true,
        'no_whitespace_before_comma_in_array' => true,
        'trim_array_spaces' => true,

        // Syntax
        'array_syntax' => ['syntax' => 'short'],
        'lowercase_keywords' => true,
        'constant_case' => ['case' => 'lower'],
        'elseif' => true,
        'trailing_comma_in_multiline' => ['elements' => ['arrays', 'parameters']],

        // Imports
        'ordered_imports' => ['sort_algorithm' => 'alpha', 'imports_order' => ['class', 'function', 'const']],
        'no_unused_imports' => true,

        // Blank lines
        'blank_line_before_statement' => ['statements' => ['return']],
        'no_extra_blank_lines' => ['tokens' => ['extra', 'curly_brace_block']],
        'class_attributes_separation' => ['elements' => ['method' => 'one']],
        'single_line_empty_body' => false,
        'single_blank_line_at_eof' => false,

        // PHPDoc
        'phpdoc_order' => ['order' => ['param', 'return', 'throws']],
        'phpdoc_align' => ['align' => 'left'],
    ]);
