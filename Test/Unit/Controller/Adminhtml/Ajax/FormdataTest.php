<?php

declare(strict_types=1);

namespace Dotdigitalgroup\PageBuilder\Test\Unit\Controller\Adminhtml\Ajax;

use Dotdigitalgroup\PageBuilder\Api\FormManagementInterface;
use Dotdigitalgroup\PageBuilder\Controller\Adminhtml\Ajax\Formdata;
use Dotdigitalgroup\PageBuilder\Model\Form\FormData as FormDataModel;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class FormdataTest extends TestCase
{
    /**
     * @var FormManagementInterface|MockObject
     */
    private $formManagementMock;

    /**
     * @var Json|MockObject
     */
    private $jsonMock;

    /**
     * @var Formdata
     */
    private $controller;

    protected function setUp(): void
    {
        $requestMock = $this->createMock(RequestInterface::class);
        $requestMock->method('getParam')->with('form_id')->willReturn('123');

        $contextMock = $this->createMock(Context::class);
        $contextMock->method('getRequest')->willReturn($requestMock);

        $this->formManagementMock = $this->createMock(FormManagementInterface::class);
        $this->jsonMock = $this->createMock(Json::class);

        $jsonFactoryMock = $this->createMock(JsonFactory::class);
        $jsonFactoryMock->method('create')->willReturn($this->jsonMock);

        $this->controller = new Formdata($contextMock, $this->formManagementMock, $jsonFactoryMock);
    }

    public function testExecuteReturnsFormDataAsArray(): void
    {
        $data = ['form_name' => 'My form', 'form_page_id' => 'ABC'];
        $formDataMock = $this->createMock(FormDataModel::class);
        $formDataMock->method('__toArray')->willReturn($data);

        $this->formManagementMock->expects($this->once())
            ->method('augmentFormData')
            ->with('123')
            ->willReturn($formDataMock);

        $this->jsonMock->expects($this->once())->method('setData')->with($data);

        $this->assertSame($this->jsonMock, $this->controller->execute());
    }

    public function testExecuteReturnsEmptyArrayWhenFormDataIsNull(): void
    {
        $this->formManagementMock->expects($this->once())
            ->method('augmentFormData')
            ->with('123')
            ->willReturn(null);

        $this->jsonMock->expects($this->once())->method('setData')->with([]);

        $this->assertSame($this->jsonMock, $this->controller->execute());
    }
}
