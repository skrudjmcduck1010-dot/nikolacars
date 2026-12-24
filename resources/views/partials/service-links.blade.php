@php
  $serviceLinks = [
    'prigon-tesla-usa' => ['Пригін Tesla із США', 'Пригон Tesla из США'],
    'tesla-service' => ['Технічне обслуговування Tesla', 'Техническое обслуживание Tesla'],
    'vidnovlennya-sertyfikativ-tesla' => ['Відновлення сертифікатів Tesla', 'Восстановление сертификатов Tesla'],
    'firmware-auto' => ['Прошивка авто', 'Прошивка авто'],
    'tesla-navigation-firmware' => ['Прошивка навігації', 'Прошивка навигации'],
    'tesla-battery-repair' => ['Ремонт батареї', 'Ремонт батареи'],
    'tesla-drive-unit-oil-repair' => ['Заміна мастила в редукторі', 'Замена масла в редукторе'],
    'tesla-ccs-charge-port-repair' => ['Ремонт порту заряджання CCS', 'Ремонт порта зарядки CCS'],
    'tesla-air-strut-repair' => ['Ремонт пневмостійок', 'Ремонт пневмостоек'],
  ];
@endphp
@foreach($serviceLinks as $slug => $labels)
  <a href="{{ $loc === 'ru' ? '/ru' : '' }}/services/{{ $slug }}/">{{ $labels[$loc === 'ru' ? 1 : 0] }}</a>
@endforeach
