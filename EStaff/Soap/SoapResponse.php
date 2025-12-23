<?php

namespace App\EStaff\Soap;

/**
 * SOAP response builder.
 */
class SoapResponse
{
    private string $body = '';

    /**
     * Builds successful SOAP response.
     *
     * @param string $method
     * @param array<string, scalar> $fields
     *
     * @return self
     */
    public function success(string $method, array $fields = []): self
    {
        $xml = "<{$method}>";

        foreach ($fields as $key => $value) {
            $xml .= "<{$key}>" . htmlspecialcharsbx((string)$value) . "</{$key}>";
        }

        $xml .= "</{$method}>";

        $this->body = $xml;
        return $this;
    }

    /**
     * Builds successful SOAP response with list of items.
     *
     * @param string $method
     * @param string $itemName
     * @param array<int, array<string, scalar>> $items
     *
     * @return self
     */
    public function successList(string $method, string $itemName, array $items): self
    {
        $xml = "<{$method}><items>";

        foreach ($items as $item) {
            $xml .= "<{$itemName}>";

            foreach ($item as $key => $value) {
                $xml .= "<{$key}>" . htmlspecialcharsbx((string)$value) . "</{$key}>";
            }

            $xml .= "</{$itemName}>";
        }

        $xml .= "</items></{$method}>";

        $this->body = $xml;
        return $this;
    }


    /**
     * Returns full SOAP XML response.
     *
     * @return string
     */
    public function toXml(): string
    {
        return self::wrapEnvelope($this->body);
    }

    /**
     * Builds SOAP Fault response.
     *
     * @param string|\Throwable $error
     * @param string $code
     *
     * @return string
     */
    public static function fault(string|\Throwable $error, string $code = 'Server'): string
    {
        $message = $error instanceof \Throwable ? $error->getMessage() : $error;

        $faultXml =
            '<soap:Fault>' .
            '<faultcode>' . htmlspecialcharsbx($code) . '</faultcode>' .
            '<faultstring>' . htmlspecialcharsbx($message) . '</faultstring>' .
            '</soap:Fault>';

        return self::wrapEnvelope($faultXml);
    }

    /**
     * Wraps the body in a SOAP Envelope.
     *
     * @param string $body
     * @return string
     */
    private static function wrapEnvelope(string $body): string
    {
        return
            '<?xml version="1.0" encoding="UTF-8"?>' .
            '<soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">' .
            '<soap:Body>' .
            $body .
            '</soap:Body>' .
            '</soap:Envelope>';
    }
}
