<?php

declare(strict_types=1);

namespace Dotdigitalgroup\PageBuilder\Test\Unit\Model\Form;

use Dotdigitalgroup\Email\Helper\Data;
use Dotdigitalgroup\Email\Model\Apiconnector\Client;
use Dotdigitalgroup\PageBuilder\Api\Data\FormDataInterface;
use Dotdigitalgroup\PageBuilder\Api\Data\FormDataInterfaceFactory;
use Dotdigitalgroup\PageBuilder\Api\Data\FormOptionInterfaceFactory;
use Dotdigitalgroup\PageBuilder\Model\Form\FormManagement;
use Magento\Framework\Webapi\Rest\Request;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FormManagementTest extends TestCase
{
    /**
     * @var FormDataInterfaceFactory|MockObject
     */
    private $formDataFactoryMock;

    /**
     * @var Request|MockObject
     */
    private $requestMock;

    /**
     * @var Client|MockObject
     */
    private $clientMock;

    /**
     * @var FormManagement
     */
    private $formManagement;

    protected function setUp(): void
    {
        $helperMock = $this->createMock(Data::class);
        $this->formDataFactoryMock = $this->getMockBuilder(FormDataInterfaceFactory::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['create'])
            ->getMock();
        $this->requestMock = $this->createMock(Request::class);
        $this->clientMock = $this->createMock(Client::class);

        $helperMock->method('getWebsiteApiClient')->willReturn($this->clientMock);

        $this->formManagement = new FormManagement(
            $helperMock,
            $this->createMock(FormOptionInterfaceFactory::class),
            $this->formDataFactoryMock,
            $this->requestMock
        );
    }

    /**
     * @return array
     */
    public static function invalidFormProvider(): array
    {
        return [
            'form not found (null)' => [null],
            'form not found (false)' => [false],
            'form without url property' => [(object) ['name' => 'No URL']],
        ];
    }

    /**
     * @param mixed $ECForm
     */
    #[DataProvider('invalidFormProvider')]
    public function testAugmentFormDataReturnsNullForInvalidForm($ECForm): void
    {
        $this->requestMock->method('getPost')->with('form_data')->willReturn(['account_select' => 1]);
        $this->clientMock->expects($this->once())->method('getFormById')->with('42')->willReturn($ECForm);
        $this->formDataFactoryMock->expects($this->never())->method('create');

        $this->assertNull($this->formManagement->augmentFormData(42));
    }

    public function testAugmentFormDataReturnsEmbeddedFormData(): void
    {
        $this->assertFormDataBuilt(
            'embedded',
            '//rl.dotdigital-pages.com' . FormManagement::EMBEDDED_URL,
            FormManagement::FORM_SHARING_EMBED
        );
    }

    public function testAugmentFormDataReturnsPopoverFormData(): void
    {
        $this->assertFormDataBuilt(
            'popover',
            '//rl.dotdigital-pages.com' . FormManagement::POPOVER_URL,
            FormManagement::FORM_SHARING_POPOVER
        );
    }

    private function assertFormDataBuilt(string $style, string $expectedSrcPrefix, string $expectedSharing): void
    {
        $this->requestMock->method('getPost')->with('form_data')->willReturn([
            'account_select' => 1,
            'form_style' => $style,
            'show_after' => '5',
            'appearances' => 'bottom',
            'enable_use_esc' => 1,
            'show_mobile' => 1,
        ]);
        $this->clientMock->method('getFormById')->with('42')->willReturn((object) [
            'name' => 'My form',
            'url' => 'https://rl.dotdigital-pages.com/p/52SG-3ML/heading',
        ]);

        $formData = $this->createMock(FormDataInterface::class);
        $formData->expects($this->once())->method('setFormName')->with('My form')->willReturnSelf();
        $formData->expects($this->once())->method('setFormPageId')->with('52SG-3ML/heading')->willReturnSelf();
        $formData->expects($this->once())->method('setFormDomain')->with('rl.dotdigital-pages.com')
            ->willReturnSelf();
        $formData->expects($this->once())->method('setScriptSrc')
            ->with($this->stringStartsWith($expectedSrcPrefix . '?'))->willReturnSelf();
        $formData->expects($this->once())->method('setFormSharing')->with($expectedSharing)->willReturnSelf();
        $formData->expects($this->once())->method('setFormAttachment')->with('ddg-form-52SG-3ML-heading')
            ->willReturnSelf();

        $this->formDataFactoryMock->expects($this->once())->method('create')->willReturn($formData);

        $this->assertSame($formData, $this->formManagement->augmentFormData(42));
    }
}
