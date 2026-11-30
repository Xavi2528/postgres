@ECHO OFF
CLS
ECHO 
ECHO                    COPIA SEGURETAT 
ECHO                    UNIDAD DESTINO %1                                

A:
cd\
MD %1
MD %1\COMPO
MD %1\DBF
C:
DEL SEGCWIN.ZIP
PKZIP SEGCWIN *.dbf *.PAS *.DPR  *.DOF *.RES *.BAT
COPY SEGCWIN.ZIP A:\%1
COPY c:\facwin\*.DBF A:\%1\DBF\*.*
COPY c:\facwin\COMPO\*.* A:\%1\COMPO\*.*

c:
ECHO    ***  COPIA DE SEGURIDAD REALIZADA ***
PAUSE
