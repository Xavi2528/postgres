@ECHO OFF
CLS
ECHO 
ECHO                    COPIA SEGURETAT 
ECHO                    UNIDAD DESTINO %1                                

a:
cd\
MD %1
MD %1\DBF

COPY c:\facwin\fuentes\*.pas a:\%1\*.*
COPY c:\facwin\fuentes\*.dof a:\%1\*.*
COPY c:\facwin\fuentes\*.res a:\%1\*.*
COPY c:\facwin\fuentes\*.dcu a:\%1\*.*
COPY c:\facwin\fuentes\*.dfm a:\%1\*.*
COPY c:\facwin\fuentes\*.bat a:\%1\*.*

COPY c:\facwin\*.DBF a:\%1\DBF\*.*

c:
ECHO    ***  COPIA DE SEGURIDAD REALIZADA ***
PAUSE
