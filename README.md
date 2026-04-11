
VALIO ÑONGA PORQ JAVI ME CORRIGIO TODO

La version 1 es Linux friendly pero tambien funciona para windows
1. gitignore es la raiz del proyecto
2. en gitkeep esta el archivo data.json vacio
3.  el proyecto debe estar organizado así:

    public/ (Aquí van tu index.html, style.css, etc.)

    data/ (La carpeta donde se guardan los JSON)

    vendor/ (Generado por Composer, no se sube)

    servidor.php (Tu código de ReactPHP)

    composer.json (La lista de dependencias)

    
![imagen](https://github.com/user-attachments/assets/db64cb76-7c95-4fc0-9eb9-032db7e45606)

5. instalar compose para que todo les funcione, ya que este creara la carpeta vendor
6. ejecutar el servidor con php server.php
7. si usan linux darle permisos a la carpeta con chmod -R 777 data/
8. no tengan abierto el data.json y si les tira error delen al archivo no guardar, confien en lo q sale en la pagina web 
