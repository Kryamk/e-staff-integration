<?php

namespace App\EStaff\Soap;

use SimpleXMLElement;

/**
 * SOAP request wrapper.
 *
 * Parses incoming SOAP XML and provides access to method name and request body.
 *
 * @throws SoapException
 */
class SoapRequest
{
    private SimpleXMLElement $xml;
    private string $method;

    private function __construct(SimpleXMLElement $xml, string $method)
    {
        $this->xml = $xml;
        $this->method = $method;
    }

    /**
     * Creates SOAP request from global environment.
     *
     * Supports mock mode via ?mock=MethodName.
     *
     * @return self
     * @throws SoapException
     */
    public static function fromGlobals(): self
    {
        $raw = file_get_contents('php://input');

        if (!empty($_GET['mock'])) {
            $mockMethod = preg_replace('~[^a-zA-Z0-9_-]~', '', $_GET['mock']);
            $mockFile = $_SERVER['DOCUMENT_ROOT'] . '/local/include/app/EStaff/mocks/' . $mockMethod . '.xml';

            if (!is_file($mockFile)) {
                throw new SoapException("Mock file not found: {$mockMethod}");
            }

            $raw = file_get_contents($mockFile);
        }

        if (!$raw) {
            throw new SoapException('Empty request body');
        }

        $xml = simplexml_load_string($raw);

        if ($xml === false) {
            throw new SoapException('Invalid XML');
        }

        $namespaces = $xml->getNamespaces(true);
        $soapNs = $namespaces['soap'] ?? 'http://schemas.xmlsoap.org/soap/envelope/';

        $xml->registerXPathNamespace('s', $soapNs);

        $bodyNodes = $xml->xpath('//s:Body/*');

        if (empty($bodyNodes)) {
            throw new SoapException('SOAP Body is empty');
        }

        $method = $bodyNodes[0]->getName();

        return new self($xml, $method);
    }

    /**
     * Returns SOAP method name.
     *
     * @return string
     */
    public function getMethod(): string
    {
        return $this->method;
    }

    /**
     * Returns SOAP body node for current method.
     *
     * @return SimpleXMLElement
     * @throws SoapException
     */
    public function getBody(): SimpleXMLElement
    {
        $nodes = $this->xml->xpath("//s:Body/{$this->method}");

        if (empty($nodes)) {
            throw new SoapException("Malformed {$this->method} request");
        }

        return $nodes[0];
    }
}
