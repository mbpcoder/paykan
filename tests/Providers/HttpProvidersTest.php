<?php

namespace MbpCoder\Payment\Tests\Providers;

use MbpCoder\Payment\Config\Config;
use MbpCoder\Payment\Exceptions\GatewayException;
use MbpCoder\Payment\Providers\Sadad;
use MbpCoder\Payment\Providers\Sep;
use MbpCoder\Payment\Providers\Sepehrpay;
use MbpCoder\Payment\Tests\TestCase;

class HttpProvidersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::getRepository()->set('channels.ipg.provider.sadad', [
            'terminal_id' => 't', 'merchant_id' => 'm', 'key' => base64_encode(str_repeat('k', 24)),
        ]);
        Config::getRepository()->set('channels.ipg.provider.sep', ['terminal_id' => 't']);
        Config::getRepository()->set('channels.ipg.provider.sepehrpay', ['terminalId' => 't']);
    }

    public function test_sadad_initial_and_verify(): void
    {
        $this->fakeHttp([
            $this->jsonResponse(['ResCode' => 0, 'Token' => 'tok']),
            $this->jsonResponse(['ResCode' => 0, 'RetrivalRefNo' => '9']),
        ]);

        $this->assertSame('tok', (new Sadad())->initial(1000, 1)->paymentToken);
        $this->assertSame('9', (new Sadad())->verify('tok', 1000)->referenceCode);
    }

    public function test_sep_initial_verify_and_refund(): void
    {
        $this->fakeHttp([
            $this->jsonResponse(['Status' => 1, 'Token' => 'tok']),
            $this->jsonResponse(['Status' => 1]),
            $this->jsonResponse(['Status' => 1]),
        ]);

        $this->assertSame('tok', (new Sep())->initial(1000, 1)->paymentToken);
        $this->assertTrue((new Sep())->verify('ref', 1000)->isSuccess());
        $this->assertTrue((new Sep())->refund('ref', 1000));
    }

    public function test_sepehrpay_initial_verify_and_refund(): void
    {
        $this->fakeHttp([
            $this->jsonResponse(['Status' => 0, 'Accesstoken' => 'tok']),
            $this->jsonResponse(['Status' => 'Ok', 'ReturnId' => 1000]),
            $this->jsonResponse(['Status' => 0]),
        ]);

        $this->assertSame('tok', (new Sepehrpay())->initial(1000, 1)->paymentToken);
        $this->assertTrue((new Sepehrpay())->verify('ref', 1000)->isSuccess());
        $this->assertTrue((new Sepehrpay())->refund('ref', 1000));
    }

    public function test_gateway_http_error_is_a_gateway_exception(): void
    {
        $this->fakeHttp([$this->jsonResponse([], 503)]);

        $this->expectException(GatewayException::class);
        $this->expectExceptionCode(503);

        (new Sep())->verify('ref', 1000);
    }
}
