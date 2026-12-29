<?php


namespace Okay\Modules\OkayCMS\NovaposhtaCost\Helpers;


use Okay\Core\Settings;
use Okay\Modules\OkayCMS\NovaposhtaCost\DTO\NPCitiesCollectionDTO;
use Okay\Modules\OkayCMS\NovaposhtaCost\DTO\NPCityDTO;
use Okay\Modules\OkayCMS\NovaposhtaCost\DTO\NPWarehouseDTO;
use Okay\Modules\OkayCMS\NovaposhtaCost\DTO\NPWarehousesCollectionDTO;
use Okay\Modules\OkayCMS\NovaposhtaCost\DTO\NPWarehouseTypeDTO;
use Psr\Log\LoggerInterface;

class NPApiHelper
{
    private string $lastCallError = '';
    private Settings $settings;
    private LoggerInterface $logger;

    public function __construct(
        Settings $settings,
        LoggerInterface $logger
    ) {
        $this->settings = $settings;
        $this->logger = $logger;
    }

    /**
     * Метод достает типы отделений из API Новой Почты
     * @return NPWarehouseTypeDTO[]
     */
    public function getWarehouseTypes(): array
    {
        $request = [
            "modelName" => "Address",
            "calledMethod" => "getWarehouseTypes",
        ];

        $response = $this->request($request, false);
        if (!empty($response->success)) {
            $result = [];
            foreach ($response->data as $warehouseTypeData) {
                $name = $nameRu = htmlspecialchars($warehouseTypeData->Description);
                if (!empty($warehouseTypeData->DescriptionRu)) {
                    $nameRu = htmlspecialchars($warehouseTypeData->DescriptionRu);
                }
                $result[] = new NPWarehouseTypeDTO(
                    $name,
                    $nameRu,
                    $warehouseTypeData->Ref
                );
            }
            return $result;
        }
        return [];
    }

    public function checkApiKey(): string
    {
        $request = [
            "modelName" => "Address",
            "calledMethod" => "getWarehouseTypes",
        ];

        $this->request($request);
        return $this->getLastCallError();
    }

    public function getWarehouses(string $warehouseType, int $page, int $limit): ?NPWarehousesCollectionDTO
    {
        $request = [
            "modelName" => "Address",
            "calledMethod" => "getWarehouses",
            "methodProperties" => [
                "TypeOfWarehouseRef" => $warehouseType,
                "Page" => (string) $page,
                "Limit" => (string) $limit,
            ]
        ];

        $response = $this->request($request);
        if (!empty($response->success)) {
            $warehousesDTO = new NPWarehousesCollectionDTO();
            if (!empty($response->data)) {
                foreach ($response->data as $warehouseData) {
                    // Перевіряємо тип, оскільки НП може повернути відділення не того типу і вони задублюються на сайті
                    if ($warehouseData->TypeOfWarehouse != $warehouseType) {
                        continue;
                    }
                    $name = htmlspecialchars((string) $warehouseData->Description);
                    $name = preg_replace('~(?:(№\d+)\S*)~', '$1', $name);
                    $warehouseDTO = new NPWarehouseDTO(
                        $name,
                        $warehouseData->Ref,
                        $warehouseData->CityRef,
                        $warehouseData->TypeOfWarehouse,
                        (int)$warehouseData->Number
                    );
                    if (!empty($warehouseData->DescriptionRu)) {
                        $nameRu = htmlspecialchars((string) $warehouseData->DescriptionRu);
                        $nameRu = preg_replace('~(?:(№\d+)\S*)~', '$1', $nameRu);
                        $warehouseDTO->setNameRu($nameRu);
                    }
                    $warehousesDTO->setWarehouse($warehouseDTO);
                }
            }
            return $warehousesDTO;
        } else {
            return null;
        }
    }

    public function getCities(int $page, int $limit): ?NPCitiesCollectionDTO
    {
        $request = [
            "modelName" => "Address",
            "calledMethod" => "getCities",
            "methodProperties" => [
                "Page" => (string) $page,
                "Limit" => (string) $limit,
            ],
        ];

        $response = $this->request($request);
        if (!empty($response->success)) {
            $citiesDTO = new NPCitiesCollectionDTO();
            if (!empty($response->data)) {
                foreach ($response->data as $cityData) {
                    $cityDTO = new NPCityDTO(
                        NPCityDTO::addTypePrefix(
                            htmlspecialchars((string) $cityData->Description),
                            (string) ($cityData->SettlementTypeDescription ?? '')
                        ),
                        $cityData->Ref
                    );
                    if (!empty($cityData->DescriptionRu)) {
                        $cityDTO->setNameRu(NPCityDTO::addTypePrefix(
                            htmlspecialchars((string) $cityData->DescriptionRu),
                            (string) ($cityData->SettlementTypeDescriptionRu ?? '')
                        ));
                    }
                    $citiesDTO->setCity($cityDTO);
                }
            }
            return $citiesDTO;
        } else {
            return null;
        }
    }

    public function getLastCallError(): string
    {
        return $this->lastCallError;
    }

    public function request(array $requestParams, bool $isUseApiKey = true)
    {
        if (empty($requestParams)) {
            return false;
        }
        if ($isUseApiKey) {
            $requestParams["apiKey"] = $this->settings->get('newpost_key');
        }

        $maxRetries = 3;
        $retryDelay = 1;
        $retryErrno = [6, 7, 35, 28, 52, 56];

        $attempt = 0;

        do {
            $attempt++;

            $ch = curl_init();

            curl_setopt($ch, CURLOPT_URL, 'https://api.novaposhta.ua/v2.0/json/');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Content-Type: application/json",
                "Connection: close"
            ]);
            curl_setopt($ch, CURLOPT_HEADER, 0);

            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            
            curl_setopt($ch, CURLOPT_CUSTOMREQUEST , 'POST');

            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($requestParams));

            curl_setopt($ch, CURLOPT_SSLVERSION, CURL_SSLVERSION_TLSv1_2);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
            curl_setopt($ch, CURLOPT_AUTOREFERER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);

            $response = curl_exec($ch);
            $status   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $errno    = curl_errno($ch);
            $error    = curl_error($ch);

            if (PHP_VERSION_ID < 80000) { curl_close($ch); }

            $tooManyRequests = false;
            if ($response !== false) {
                $responseJson = json_decode($response);

                if (!empty($responseJson->errors)
                    && in_array('To many requests', $responseJson->errors, true)
                ) {
                    $this->lastCallError = "To many requests";
                    $this->logger->error('Novaposhta cost error: "' . $this->lastCallError . '"');
                    $tooManyRequests = true;
                } else {
                    break;
                }
            }

            if (!$tooManyRequests && !in_array($errno, $retryErrno, true)) {
                $this->lastCallError = "CURL response code:$status error #{$errno}: {$error}";
                $this->logger->error('Novaposhta cost error: "' . $this->lastCallError . '"');
                return false;
            }

            $this->logger->warning(sprintf(
                'Novaposhta cost warning retry %d/%d: CURL #%d %s status http:%d',
                $attempt,
                $maxRetries,
                $errno,
                $error,
                $status
            ));

            sleep($tooManyRequests ? 5 * $attempt : $retryDelay);

        } while ($attempt < $maxRetries);

        if ($response === false) {
            $this->lastCallError = "CURL failed after {$maxRetries} retries. Last error #{$errno}: {$error}";
            $this->logger->error('Novaposhta cost error: "' . $this->lastCallError . '"');
            return false;
        }

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->lastCallError = 'Invalid JSON response';
            $this->logger->error('Novaposhta cost error: "' . $this->lastCallError . '"');
            return false;
        }

        if (!empty($responseJson->errors)) {
            $this->lastCallError = implode('<br>', (array) $responseJson->errors);

            if (strpos($this->lastCallError, 'API key') !== false) {
                $this->settings->set('np_api_key_error', $this->lastCallError);
            }

            $this->logger->error('Novaposhta cost error: "' . $this->lastCallError . '"');
            return false;
        }
        if (!empty($responseJson->success)) {
            if (!isset($responseJson->data)) {
                $this->lastCallError = 'Response data is empty';
                $this->logger->error('Novaposhta cost error: "' . $this->lastCallError . '"');
                return false;
            }
            return $responseJson;
        }

        return false;
    }
}