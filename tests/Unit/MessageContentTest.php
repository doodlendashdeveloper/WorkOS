<?php

use App\Support\MessageContent;

it('preserves supported formatting and Unicode emoji', function () {
    $html = (new MessageContent)->sanitize('<p><strong>Bold</strong> <em>italic</em> 😀</p><ol><li data-list="bullet">item</li></ol><pre><code>return true;</code></pre>');

    expect($html)
        ->toContain('<strong>Bold</strong>')
        ->toContain('<em>italic</em>')
        ->toContain('😀')
        ->toContain('<li data-list="bullet">item</li>')
        ->toContain('<pre><code>return true;</code></pre>');
});

it('removes active content and unsafe link attributes', function () {
    $html = (new MessageContent)->sanitize('<p onclick="alert(1)">Text<img src=x onerror="alert(1)"><script>alert(1)</script><a href="java&#x0A;script:alert(1)" target="_self">link</a></p>');

    expect($html)
        ->toContain('<p>Textlink</p>')
        ->not->toContain('<img')
        ->not->toContain('<script')
        ->not->toContain('onclick')
        ->not->toContain('onerror')
        ->not->toContain('javascript:');
});

it('keeps safe links and identifies visually empty content', function () {
    $sanitizer = new MessageContent;
    $html = $sanitizer->sanitize('<a href="https://example.com">safe</a> <a href="mailto:hello@example.com">email</a>');

    expect($html)
        ->toContain('href="https://example.com"')
        ->toContain('href="mailto:hello@example.com"')
        ->toContain('rel="noopener noreferrer"');

    expect($sanitizer->isEmpty('<p>&nbsp;<br></p>'))->toBeTrue()
        ->and($sanitizer->isEmpty('<p>😀</p>'))->toBeFalse();
});

it('preserves safe Snow formatting and strips unapproved classes and styles', function () {
    $html = (new MessageContent)->sanitize(
        '<h2 class="ql-align-center">Heading <span class="ql-size-large ql-font-serif" style="color: rgb(230, 0, 0); background-color: #fff;">styled</span></h2>'
        .'<p class="ql-indent-2 ql-direction-rtl">RTL <sup>up</sup> and <sub>down</sub></p>'
        .'<p class="ql-malicious">Safe <span class="ql-unapproved" style="background-image:url(javascript:alert(1)); color: rgb(0, 0, 0);">colored</span></p>'
    );

    expect($html)
        ->toContain('<h2 class="ql-align-center">')
        ->toContain('<span class="ql-size-large ql-font-serif" style="color: rgb(230, 0, 0); background-color: #fff">styled</span>')
        ->toContain('<p class="ql-indent-2 ql-direction-rtl">RTL <sup>up</sup> and <sub>down</sub></p>')
        ->toContain('<p>Safe <span style="color: rgb(0, 0, 0)">colored</span></p>')
        ->not->toContain('ql-malicious')
        ->not->toContain('ql-unapproved')
        ->not->toContain('background-image')
        ->not->toContain('javascript:');
});
