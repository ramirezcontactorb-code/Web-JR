<?php
// Valores iniciales. El panel guarda los cambios en gasjr-data/config.php (fuera de public_html).
return [
  'contacto' => [
    'telefono'   => '+56 9 3084 7509',
    'whatsapp'   => '+56 9 3084 7509',
    'emergencia' => '600 600 77 99',
    'extras'     => [],   // [['etiqueta' => 'Local', 'numero' => '+56 2 2345 6789', 'tipo' => 'fijo', 'wa' => false], ...]
  ],
  'local' => [
    'nombre'    => 'Gas JR',
    'direccion' => 'Luis Infante Cerda 6258',
    'comuna'    => 'Santiago',
  ],
  'local2' => [
    'activo'    => false,
    'nombre'    => 'Gas JR 2',
    'direccion' => '',
    'comuna'    => '',
    'titulo_pronto' => 'Nuevo local muy pronto',
    'texto_pronto'  => 'Estamos preparando un nuevo punto de venta. Te avisaremos aquí cuando abra.',
  ],
  'horario' => [
    'semana_dias'   => 'Lunes a sábado',
    'semana_horas'  => '9:00 a 19:30',
    'domingo_dias'  => 'Domingos y festivos',
    'domingo_horas' => '10:00 a 15:00',
    'feriados'      => [],   // fechas AAAA-MM-DD con horario de domingo
  ],
  'precios' => [
    'items' => [
      // normal = precio sin descuento · *_qr = precio con el uso de descuento QR (vacío = no aplica)
      '5'  => ['domicilio' => null, 'domicilio_qr' => null,  'local' => null, 'local_qr' => null,  'qr_activo' => false],
      '11' => ['domicilio' => null, 'domicilio_qr' => 21000, 'local' => null, 'local_qr' => 20000, 'qr_activo' => true],
      '15' => ['domicilio' => null, 'domicilio_qr' => 27000, 'local' => null, 'local_qr' => 26000, 'qr_activo' => true],
      '45' => ['domicilio' => null, 'domicilio_qr' => null,  'local' => null, 'local_qr' => null,  'qr_activo' => false],
    ],
    'texto_qr' => 'con el uso de descuento QR',
    'descuento'  => true,   // muestra “con descuento” y “escaneando el QR”
    'mas_pedido' => '11',
    'nota' => 'Precios sujetos a cambios según la fecha; consulta por teléfono o WhatsApp.',
  ],
  'reparto' => [
    'titulo'    => '¿Hasta dónde llegamos?',
    'destacado' => '',
    'texto'     => 'Repartimos en Santiago, Estación Central y las comunas cercanas al local. Si estás más lejos, pregúntanos igual.',
    'resumen'   => 'Santiago, Estación Central y alrededores',
    'comunas'   => ['Santiago','Estación Central','Quinta Normal','Recoleta','Independencia','Conchalí','Providencia','Ñuñoa','Cerrillos','Padre Hurtado','Peñaflor','Pedro Aguirre Cerda'],
  ],
  'redes' => ['facebook' => '', 'instagram' => '', 'tiktok' => ''],
  'pagos' => [
    'medios' => ['Efectivo','Débito','Crédito','Transferencia'],
    'transferencia' => ['activo' => false, 'banco' => '', 'tipo' => '', 'numero' => '', 'titular' => '', 'rut' => '', 'email' => ''],
  ],
  'aviso' => ['activo' => false, 'tipo' => 'info', 'texto' => ''],
  'pedidos' => ['registrar' => true, 'meses_guardado' => 12],
  'fotos'   => [],   // fotos subidas desde el panel (se guardan en gasjr-data/fotos)
  'seo' => [
    'titulo' => 'Gas JR · Gas licuado a domicilio',
    'descripcion' => 'Gas JR: cilindros de gas licuado de 5, 11, 15 y 45 kg con despacho a domicilio en Santiago, Estación Central y comunas cercanas, y descuentos en local.',
  ],
];
