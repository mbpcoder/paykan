<?php

namespace MbpCoder\Payment\Tests\Providers;

use Closure;
use MbpCoder\Payment\Config\Config;
use MbpCoder\Payment\Exceptions\GatewayException;
use MbpCoder\Payment\Models\PaymentResponse;
use MbpCoder\Payment\Providers\IsipaymentSamin;
use MbpCoder\Payment\Providers\NextPay;
use MbpCoder\Payment\Providers\Sadad;
use MbpCoder\Payment\Providers\SadadBNPL;
use MbpCoder\Payment\Providers\Sepehrpay;
use MbpCoder\Payment\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * A reply without a status code must never be treated as success.
 */
class MissingStatusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $key = base64_encode(str_repeat('k', 24));
        Config::getRepository()->set('channels.ipg.provider.sadad.key', $key);
        Config::getRepository()->set('channels.ipg.provider.sadad_bnpl.key', $key);
    }

    public static function calls(): array
    {
        return [
            'Sadad initial' => [fn() => (new Sadad())->initial(1000, 1)],
            'Sadad verify' => [fn() => (new Sadad())->verify('tok', 1000)],
            'Sadad callback' => [fn() => (new Sadad())->processCallback([])],
            'SadadBNPL initial' => [fn() => (new SadadBNPL())->initial(1000, 1)],
            'SadadBNPL verify' => [fn() => (new SadadBNPL())->verify('tok', 1000)],
            'SadadBNPL callback' => [fn() => (new SadadBNPL())->processCallback([])],
            'Sepehrpay initial' => [fn() => (new Sepehrpay())->initial(1000, 1)],
            'Sepehrpay verify' => [fn() => (new Sepehrpay())->verify('ref', 1000)],
            'Sepehrpay refund' => [fn() => (new Sepehrpay())->refund('ref', 1000)],
            'Sepehrpay callback' => [fn() => (new Sepehrpay())->processCallback([])],
            'IsipaymentSamin initial' => [fn() => (new IsipaymentSamin())->initial(1000, 1)],
            'IsipaymentSamin verify' => [fn() => (new IsipaymentSamin())->verify('tok', 1000)],
            'IsipaymentSamin callback' => [fn() => (new IsipaymentSamin())->processCallback([])],
            'NextPay verify' => [fn() => (new NextPay())->verify('tok', 1000)],
        ];
    }

    #[DataProvider('calls')]
    public function test_missing_status_is_not_success(Closure $call): void
    {
        $this->fakeHttp([$this->jsonResponse(['error' => 'x'])]);

        try {
            $result = $call();
        } catch (GatewayException) {
            $result = false;
        }

        $this->assertFalse($result instanceof PaymentResponse ? $result->isSuccess() : $result);
    }

    public function test_zero_status_is_still_success(): void
    {
        $this->assertTrue((new Sepehrpay())->processCallback(['respcode' => '0'])->isSuccess());
        $this->assertTrue((new SadadBNPL())->processCallback(['ResCode' => '0'])->isSuccess());
        $this->assertTrue((new IsipaymentSamin())->processCallback(['ResponseCode' => '0'])->isSuccess());
    }
}
