<?php
declare(strict_types=1);

use ideatic\l10n\String\Format\Angular;
use PHPUnit\Framework\TestCase;

require_once 'Helpers.php';


class FormatAngularTest extends TestCase
{
    use Helpers;

    public function testBasic()
    {
        $input = '<html>
        <body>
        <p i18n>
        	Hello world
        </p>
        </body>
        </html>';

        $expected = '<html>
        <body>
        <p>Hola mundo</p>
        </body>
        </html>';

        $translated = $this->_translate(new Angular(), $input, 'file.html');

        $this->assertEquals($expected, $translated);
    }

    public function testPlaceholders()
    {
        $input = '<html>
        <body>
        <p i18n>
        	Hello {{ userName | i18n:"{name}" }}
        </p>
        </body>
        </html>';

        $expected = '<html>
        <body>
        <p>Hola {{ userName }}</p>
        </body>
        </html>';

        $translated = $this->_translate(new Angular(), $input, 'file.html', 'throw');

        $this->assertEquals($expected, $translated);
    }

    public function testAttributes()
    {
        $input = '<html>
        <body>
        <div title="Hello world" i18n-title></div>
        <div title="D\'Artagnan" i18n-title></div>
        </body>
        </html>';

        $expected = '<html>
        <body>
        <div title="Hola mundo"></div>
        <div title="D&quot;Artagnan"></div>
        </body>
        </html>';

        $translated = $this->_translate(new Angular(), $input, 'file.html', 'throw');

        $this->assertEquals($expected, $translated);
    }

    public function testIcu()
    {
        $input = '<html>
        <body>
        <p i18n>
        	{n, plural, one {1 day} other {# days}}
        </p>
        </body>
        </html>';

        $expected = '<html>
        <body>
        <p>{n, plural, one {1 día} other {# días}}</p>
        </body>
        </html>';

        $format = new Angular();
        $format->fixIcuPluralHashes = false;
        $translated = $this->_translate($format, $input, 'file.html');

        $this->assertEquals($expected, $translated);
    }

    public function testIcuFixHash()
    {
        $input = '<html>
        <body>
        <p i18n>
        	{n, plural, one {1 day} other {# days}}
        </p>
        </body>
        </html>';

        $expected = '<html>
        <body>
        <p>{n, plural, one {1 día} other {{{ n | number }} días}}</p>
        </body>
        </html>';

        $format = new Angular();
        $format->fixIcuPluralHashes = true;
        $translated = $this->_translate($format, $input, 'file.html');

        $this->assertEquals($expected, $translated);
    }

    /**
     * The plural is not always the first node: the original argument name must be restored wherever it is
     */
    public function testIcuWithTextAround(): void
    {
        $input = "<p i18n>You have more than {a.length, plural, one {1 player} other {{{ a.length | number | i18n: '#' }} players}} now</p>";
        $translations = [
            'You have more than {count, plural, one {1 player} other {# players}} now'
                => 'Tienes más de {count, plural, one {1 jugador} other {# jugadores}} ahora',
        ];
        $expected = '<p>Tienes más de {a.length, plural, one {1 jugador} other {{{ a.length | number }} jugadores}} ahora</p>';

        foreach ([true, false] as $fixHashes) {
            $format = new Angular();
            $format->fixIcuPluralHashes = $fixHashes;
            $this->assertEquals($expected, $this->_translateWith($format, $input, $translations));
        }
    }

    /**
     * A # outside the plural is literal text, both for the i18n:'#' placeholder and for the fixed hashes
     */
    public function testIcuLiteralHashOutsidePlural(): void
    {
        $translations = [
            'Rank #1: {count, plural, one {1 day} other {# days}}' => 'Puesto #1: {count, plural, one {1 día} other {# días}}',
        ];

        $format = new Angular();
        $format->fixIcuPluralHashes = true;
        $this->assertEquals(
            '<p>Puesto #1: {n, plural, one {1 día} other {{{ n | number }} días}}</p>',
            $this->_translateWith($format, '<p i18n>Rank #1: {n, plural, one {1 day} other {# days}}</p>', $translations)
        );

        $format = new Angular();
        $format->fixIcuPluralHashes = false;
        $this->assertEquals(
            '<p>Puesto #1: {n, plural, one {1 día} other {# días}}</p>',
            $this->_translateWith($format, '<p i18n>Rank #1: {n, plural, one {1 day} other {# days}}</p>', $translations)
        );

        $this->assertEquals(
            '<p>Puesto #1: {n, plural, one {1 día} other {{{ n | number }} días}}</p>',
            $this->_translateWith(
                new Angular(),
                "<p i18n>Rank #1: {n, plural, one {1 day} other {{{ n | number | i18n:'#' }} days}}</p>",
                $translations
            )
        );
    }

    /**
     * Branches with nested braces (interpolations, a nested select) and HTML entities
     */
    public function testIcuNestedBranches(): void
    {
        $input = '<p i18n>Hi {{ user | i18n:"%user%" }}, {n, plural, one {1 day {g, select, a {A} other {B}}} other {# days {g, select, a {A} other {B}}}} left</p>';
        $select = "{g, select, \n\ta {A}\n\tother {B}\n}";
        $translations = [
            "Hi %user%, {count, plural, one {1 day {$select}} other {# days {$select}}} left"
                => 'Hola %user%, {count, plural, one {1 día {g, select, a {A} other {B}}} other {# días &#39;{g, select, a {A} other {B}}}} #restantes',
        ];
        $expected = '<p>Hola {{ user }}, {n, plural, one {1 día {g, select, a {A} other {B}}} other {{{ n | number }} días &#39;{g, select, a {A} other {B}}}} #restantes</p>';

        $this->assertEquals($expected, $this->_translateWith(new Angular(), $input, $translations));
    }

    /**
     * @param array<string, string> $translations
     */
    private function _translateWith(Angular $format, string $input, array $translations): string
    {
        return $format->translate(
            $input,
            fn($string) => $translations[$string->id] ?? throw new Exception("No translation for '{$string->id}'"),
            'file.html'
        );
    }
}
