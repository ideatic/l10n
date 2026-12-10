<?php

declare(strict_types=1);

use ideatic\l10n\Catalog\Serializer\JSON;
use ideatic\l10n\Catalog\Serializer\PHP;
use ideatic\l10n\Catalog\Serializer\PO;
use PHPUnit\Framework\TestCase;

/**
 * Exporting an unchanged catalog must not rewrite its file: the PHP format stamps the creation date, which would
 * otherwise show the file as modified on every export.
 */
class SerializerSaveTest extends TestCase
{
    private string $_path;

    protected function setUp(): void
    {
        $this->_path = sys_get_temp_dir() . '/l10n-save-' . uniqid() . '.php';
    }

    protected function tearDown(): void
    {
        if (is_file($this->_path)) {
            unlink($this->_path);
        }
    }

    public function testMissingFileIsWritten(): void
    {
        $serializer = new PHP();
        $content = $serializer->generate([]);

        $this->assertTrue($serializer->save($this->_path, $content));
        $this->assertSame($content, file_get_contents($this->_path));
    }

    public function testOnlyTheDateChangedKeepsTheFile(): void
    {
        $serializer = new PHP();
        $old = preg_replace('/Created .+ \*\//', 'Created Mon, 01 Jan 2024 10:00:00 +0000 */', $serializer->generate([]));
        file_put_contents($this->_path, $old);

        $new = preg_replace('/Created .+ \*\//', 'Created Tue, 10 Dec 2026 12:00:00 +0000 */', $old);

        $this->assertFalse($serializer->save($this->_path, $new));
        $this->assertSame($old, file_get_contents($this->_path), 'The old file, with its old date, must be kept');
    }

    public function testChangedContentIsWritten(): void
    {
        $serializer = new PHP();
        $old = $serializer->generate([]);
        file_put_contents($this->_path, $old);

        $new = str_replace('return [', "return [\n  'Hello' => 'Hola'", $old);

        $this->assertTrue($serializer->save($this->_path, $new));
        $this->assertSame($new, file_get_contents($this->_path));
    }

    public function testChangedCustomCommentIsWritten(): void
    {
        $serializer = new PHP();
        $serializer->comments = 'Old comment';
        file_put_contents($this->_path, $serializer->generate([]));

        $serializer->comments = 'New comment';
        $new = $serializer->generate([]);

        $this->assertTrue($serializer->save($this->_path, $new));
        $this->assertSame($new, file_get_contents($this->_path));
    }

    public function testOtherFormatsCompareTheWholeContent(): void
    {
        $serializer = new JSON();
        file_put_contents($this->_path, '{"a":"b"}');

        $this->assertFalse($serializer->save($this->_path, '{"a":"b"}'));
        $this->assertTrue($serializer->save($this->_path, '{"a":"c"}'));
        $this->assertSame('{"a":"c"}', file_get_contents($this->_path));
    }

    public function testPoOnlyTheRevisionDateChangedKeepsTheFile(): void
    {
        $serializer = new PO();
        $serializer->locale = 'es';
        $old = preg_replace('/PO-Revision-Date: [^\\\\]*/', 'PO-Revision-Date: Mon, 01 Jan 2024 10:00:00', $serializer->generate([]));
        file_put_contents($this->_path, $old);

        $new = preg_replace('/PO-Revision-Date: [^\\\\]*/', 'PO-Revision-Date: Thu, 10 Dec 2026 12:00:00', $old);
        $this->assertNotSame($old, $new);

        $this->assertFalse($serializer->save($this->_path, $new));
        $this->assertSame($old, file_get_contents($this->_path), 'The old file, with its old date, must be kept');

        $changed = $new . "\nmsgid \"Hello\"\nmsgstr \"Hola\"\n";
        $this->assertTrue($serializer->save($this->_path, $changed));
        $this->assertSame($changed, file_get_contents($this->_path));
    }

    /** Two exports of the same catalog in a format without volatile parts give the same file */
    public function testJsonGeneratedTwiceIsNotRewritten(): void
    {
        $serializer = new JSON();
        $serializer->locale = 'es';
        file_put_contents($this->_path, $serializer->generate([]));

        $this->assertFalse($serializer->save($this->_path, $serializer->generate([])));
    }
}
