<?php
/**
 * Created by PhpStorm.
 * User: ceci
 * Date: 6/3/2018
 * Time: 1:51 PM
 */

namespace AppBundle\Service;


use AppBundle\Constant\Config;
use Symfony\Component\Yaml\Yaml;

class YamlParametersManager
{
    private static $FILE_PATH = __DIR__ . '/../../../app/config/parameters.yml';

    public function __construct()
    {
    }

    public function getYamlParameters(): array
    {
        return self::getFile()["parameters"];
    }

    public function saveYamlParameters(array $params): void
    {
        $file = self::getFile()["parameters"];
        $resFile = self::getFile();
        foreach ($file as $key => $val) {
            if (array_key_exists($key, $params)) {
                $resFile["parameters"][$key] = $params[$key];
            }
        }
        $yamlFile = Yaml::dump($resFile);
        file_put_contents(self::$FILE_PATH, $yamlFile);
    }

    public static function getMailerUsername(): string
    {
        $user = self::getFile()["parameters"]["mailer_user"] ?? null;
        return is_string($user) && $user !== '' ? $user : Config::$MAILER_EMAIL_ADDRESS;
    }

    public static function getDeliveryPrice(): float
    {
        $val = floatval(self::getFile()["parameters"]["delivery_price"] ?? 0);

        return $val;
    }

    private static function getFile(): array
    {
        return Yaml::parse(file_get_contents(self::$FILE_PATH));
    }
}