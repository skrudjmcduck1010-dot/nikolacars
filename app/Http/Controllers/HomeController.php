<?php

namespace App\Http\Controllers;

use App\Services\FeaturedParts;
use App\Services\SkladStorefrontClient;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(SkladStorefrontClient $client): View
    {
        $ru = request()->is('ru');
        $locale = $ru ? 'ru' : 'uk';
        $pathNoLocale = '/';
        $featuredParts = FeaturedParts::load($client, $locale);
        $services = [
            [
                'slug' => 'services/tesla-service',
                'title' => $ru ? 'Сервис Tesla' : 'Сервіс Tesla',
                'desc' => $ru ? 'Диагностика, ремонт и техническое обслуживание' : 'Діагностика, ремонт та технічне обслуговування',
            ],
            [
                'slug' => 'services/vidnovlennya-sertyfikativ-tesla',
                'title' => $ru ? 'Восстановление сертификатов' : 'Відновлення сертифікатів',
                'desc' => $ru ? 'Проверка статуса и вариантов восстановления' : 'Перевірка статусу та варіантів відновлення',
            ],
            [
                'slug' => 'services/prigon-tesla-usa',
                'title' => $ru ? 'Пригон из США' : 'Пригін із США',
                'desc' => $ru ? 'Подбор, доставка, растаможка' : 'Підбір, доставка, розмитнення',
            ],
        ];

        return view('home', compact('locale', 'pathNoLocale', 'services', 'featuredParts'));
    }
}
