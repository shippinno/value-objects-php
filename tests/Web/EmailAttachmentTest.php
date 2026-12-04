<?php

namespace Tanigami\ValueObjects\Web;

use PHPUnit\Framework\TestCase;

class EmailAttachmentTest extends TestCase
{
    public function testCreateJsonEmailAttachment()
    {
        $emailAttachment = new EmailAttachment('{"DUMMY":"JSON"}', 'dummy.json');
        $this->assertSame('{"DUMMY":"JSON"}', $emailAttachment->content());
        $this->assertSame('dummy.json', $emailAttachment->fileName());
        $this->assertSame('application/json', $emailAttachment->mimeType());
    }

    public function testFileNameHasToHaveExtension()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File name does not have extension: filename');
        new EmailAttachment('file_content', 'filename');
    }

    public function testFileNameCannotBeWithUnknownExtension()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Mime type cannot be detected by extension: lol');
        new EmailAttachment('file_content', 'filename.lol');
    }
}
