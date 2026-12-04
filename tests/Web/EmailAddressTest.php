<?php

namespace Tanigami\ValueObjects\Web;

use PHPUnit\Framework\TestCase;

class EmailAddressTest extends TestCase
{
    public function testConstructorThrowsExceptionIfUrlIsInvalid()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address: this_is_not_email_address');
        new EmailAddress('this_is_not_email_address');
    }

    public function testConstructorValidatesStrict()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address: email..@example.com');
        new EmailAddress('email..@example.com');
    }

    public function testConstructorValidatesSoft()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid email address: this_is_not_email_address');
        new EmailAddress('email..@example.com', true);
        new EmailAddress('this_is_not_email_address', true);
    }

    public function testGetterReturnsValueString()
    {
        $this->assertSame('tanigami@gmail.com', (new EmailAddress('tanigami@gmail.com'))->emailAddress());
    }

    public function testEquelsReturnsTrueIfUrlsAreSame()
    {
        $this->assertTrue((new EmailAddress('tanigami@gmail.com'))->equals(new EmailAddress('tanigami@gmail.com')));
        $this->assertFalse((new EmailAddress('tanigami@gmail.com'))->equals(new EmailAddress('email@example.com')));
    }
}
