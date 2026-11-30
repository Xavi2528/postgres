@ECHO OFF
CLS
ECHO 
ECHO                    COPIA SEGURETAT 
ECHO                    UNIDAD DESTINO %1                                

D:
cd\
MD %1
CD %1
MD COPIAS
MD paradox
MD TRASPAS
MD REVISION

COPY c:\facwin\FORMATO.ZIP D:\%1
COPY c:\facwin\BALAN.ZIP D:\%1
COPY c:\facwin\*.DB D:\%1

COPY c:\facwin\fuentes\*.pas D:\%1
COPY c:\facwin\fuentes\*.dof D:\%1
COPY c:\facwin\fuentes\*.res D:\%1
COPY c:\facwin\fuentes\*.dfm D:\%1
COPY c:\facwin\fuentes\*.DPR D:\%1
COPY c:\facwin\fuentes\*.dsk D:\%1
COPY c:\facwin\fuentes\*.ddp D:\%1
COPY c:\facwin\fuentes\*.CFG D:\%1
COPY c:\facwin\fuentes\*.bat D:\%1

COPY c:\facwin\TRASPAS\*.pas D:\%1\traspas
COPY c:\facwin\TRASPAS\*.dof D:\%1\traspas
COPY c:\facwin\TRASPAS\*.res D:\%1\traspas
COPY c:\facwin\TRASPAS\*.dfm D:\%1\traspas
COPY c:\facwin\TRASPAS\*.DPR D:\%1\traspas
COPY c:\facwin\TRASPAS\*.Dsk D:\%1\traspas
COPY c:\facwin\TRASPAS\*.ddp D:\%1\traspas
COPY c:\facwin\TRASPAS\*.cfg D:\%1\traspas

COPY c:\facwin\paradox\*.pas D:\%1\paradox
COPY c:\facwin\paradox\*.dof D:\%1\paradox
COPY c:\facwin\paradox\*.res D:\%1\paradox
COPY c:\facwin\paradox\*.dfm D:\%1\paradox
COPY c:\facwin\paradox\*.DPR D:\%1\paradox
COPY c:\facwin\paradox\*.Dsk D:\%1\paradox
COPY c:\facwin\paradox\*.ddp D:\%1\paradox
COPY c:\facwin\paradox\*.cfg D:\%1\paradox

COPY c:\facwin\paradox\Tul\TUTL*.ZIP D:\%1\paradox

COPY c:\facwin\REVISION\*.pas D:\%1\REVISION
COPY c:\facwin\REVISION\*.dof D:\%1\REVISION
COPY c:\facwin\REVISION\*.res D:\%1\REVISION
COPY c:\facwin\REVISION\*.dfm D:\%1\REVISION
COPY c:\facwin\REVISION\*.DPR D:\%1\REVISION
COPY c:\facwin\REVISION\*.Dsk D:\%1\REVISION
COPY c:\facwin\REVISION\*.ddp D:\%1\REVISION
COPY c:\facwin\REVISION\*.cfg D:\%1\REVISION

COPY c:\facwin\FUENTES\COPIA.BAT D:\%1

COPY c:\copias\*.* D:\%1\COPIAS
COPY c:\disk.bat D:\

c:
ECHO    ***  COPIA DE SEGURIDAD REALIZADA ***
PAUSE
