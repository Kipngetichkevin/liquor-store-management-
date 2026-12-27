; Liquor Store Windows installer. Built by desktop/build.sh.
; Installs for the current user, so no administrator password is needed.
Unicode true
SetCompressor /SOLID lzma
!include MUI2.nsh
!include x64.nsh

!define UNINSTALL "Software\Microsoft\Windows\CurrentVersion\Uninstall\LiquorStore"

Name "Liquor Store"
OutFile "${OUTPUT}"
InstallDir "$LOCALAPPDATA\Programs\LiquorStore"
RequestExecutionLevel user
ShowInstDetails nevershow
ShowUninstDetails nevershow
VIProductVersion "${VERSION}.0"
VIAddVersionKey ProductName "Liquor Store"
VIAddVersionKey FileDescription "Liquor Store installer"
VIAddVersionKey FileVersion "${VERSION}"
VIAddVersionKey LegalCopyright "Kevin Kipngetich"

!define MUI_ICON "${STAGE}/app.ico"
!define MUI_UNICON "${STAGE}/app.ico"
!define MUI_ABORTWARNING
!define MUI_WELCOMEPAGE_TEXT "This installs Liquor Store ${VERSION} on this computer.$\r$\n$\r$\nEverything it needs is included, and it works with no internet connection.$\r$\n$\r$\nIf Liquor Store is already installed, it will be updated. Your products, sales and settings are kept."
!define MUI_FINISHPAGE_RUN "$INSTDIR\Liquor Store.exe"
!define MUI_FINISHPAGE_RUN_TEXT "Open Liquor Store"
!insertmacro MUI_PAGE_WELCOME
!insertmacro MUI_PAGE_INSTFILES
!insertmacro MUI_PAGE_FINISH
!define MUI_UNCONFIRMPAGE_TEXT_TOP "Your products, sales, settings and backups will NOT be deleted. They stay in:$\r$\n$LOCALAPPDATA\LiquorStore"
!insertmacro MUI_UNPAGE_CONFIRM
!insertmacro MUI_UNPAGE_INSTFILES
!insertmacro MUI_LANGUAGE English

!macro CloseApp
  FindWindow $0 "LiquorStoreTray"
  ${If} $0 <> 0
    SendMessage $0 ${WM_CLOSE} 0 0 /TIMEOUT=5000
    Sleep 2500
  ${EndIf}
!macroend

; Only the program's own folders and files, never the data folder.
!macro RemoveProgram
  RMDir /r "$INSTDIR\www"
  RMDir /r "$INSTDIR\runtime"
  Delete "$INSTDIR\Liquor Store.exe"
  Delete "$INSTDIR\prepare.php"
  Delete "$INSTDIR\VERSION"
  Delete "$INSTDIR\till.txt"
  Delete "$INSTDIR\app.ico"
!macroend

Function .onInit
  ${IfNot} ${RunningX64}
    MessageBox MB_ICONSTOP "Liquor Store needs 64-bit Windows 10 or later." /SD IDOK
    Abort
  ${EndIf}
FunctionEnd

Section
  !insertmacro CloseApp
  !insertmacro RemoveProgram
  SetOutPath "$INSTDIR"
  File /r "${STAGE}/*"
  WriteUninstaller "$INSTDIR\Uninstall.exe"
  SetOutPath "$INSTDIR"
  CreateShortcut "$DESKTOP\Liquor Store.lnk" "$INSTDIR\Liquor Store.exe"
  CreateShortcut "$SMPROGRAMS\Liquor Store.lnk" "$INSTDIR\Liquor Store.exe"
  WriteRegStr HKCU "${UNINSTALL}" DisplayName "Liquor Store"
  WriteRegStr HKCU "${UNINSTALL}" DisplayVersion "${VERSION}"
  WriteRegStr HKCU "${UNINSTALL}" Publisher "Kevin Kipngetich"
  WriteRegStr HKCU "${UNINSTALL}" DisplayIcon "$INSTDIR\app.ico"
  WriteRegStr HKCU "${UNINSTALL}" UninstallString '"$INSTDIR\Uninstall.exe"'
  WriteRegDWORD HKCU "${UNINSTALL}" NoModify 1
  WriteRegDWORD HKCU "${UNINSTALL}" NoRepair 1
SectionEnd

Section Uninstall
  !insertmacro CloseApp
  !insertmacro RemoveProgram
  Delete "$INSTDIR\Uninstall.exe"
  RMDir "$INSTDIR"
  Delete "$DESKTOP\Liquor Store.lnk"
  Delete "$SMPROGRAMS\Liquor Store.lnk"
  DeleteRegKey HKCU "${UNINSTALL}"
SectionEnd
