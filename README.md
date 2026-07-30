GENERADOR LOCAL DE CURRÍCULUM
=============================

Requisitos
----------
- XAMPP con Apache y MySQL/MariaDB activos.
- PHP 8.1 o posterior con mysqli, mbstring y fileinfo.

Instalación
-----------
1. Copia la carpeta en C:\xampp\htdocs\curriculum.
2. Importa database.sql desde phpMyAdmin. El script también actualiza la primera
   versión de las tablas si ya existían.
3. Abre http://localhost/curriculum/.

Uso
---
- Completa el formulario y pulsa "Guardar currículum".
- Los registros se consultan desde "Buscar currículum".
- "Abrir / editar" carga todos los datos y permite guardar cambios.
- Puedes añadir varias redes sociales (WhatsApp, TikTok, Facebook, LinkedIn,
  Instagram, YouTube u otra personalizada); se muestran con iconos en el CV.
- Las aficiones se añaden y eliminan individualmente y se muestran como una
  lista con viñetas en el currículum.
- El color principal puede aplicarse opcionalmente al panel izquierdo.
- El color principal puede desactivarse por completo. También puedes elegir el
  color del texto y la tipografía del contenido.
- El fondo del panel izquierdo puede mostrarse oscuro, usar el color principal
  o desactivarse para dejar el panel claro.
- Los teléfonos, correos y redes sociales se generan como enlaces clicables y
  se conservan al exportar el currículum como PDF digital.
- La vista previa y la impresión admiten A4, Carta y Oficio. La imagen de fondo
  puede cubrir la hoja, mostrarse completa o estirarse al tamaño exacto.
- Cuando el contenido ocupa varias hojas, la imagen seleccionada se repite como
  fondo completo desde el inicio de cada página del PDF.
- "Descargar / imprimir PDF" abre la impresión del navegador; selecciona
  "Guardar como PDF".
- Las imágenes se guardan en uploads y deben ser JPG, PNG o WebP de hasta 5 MB.

Notas
-----
- La aplicación está diseñada para uso exclusivamente local.
- La conexión local está centralizada en db.php y usa la configuración habitual
  de XAMPP: usuario root sin contraseña.
