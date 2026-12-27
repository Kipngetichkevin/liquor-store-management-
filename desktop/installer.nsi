; Liquor Store Windows installer. Built by desktop/build.sh.
; Installs for the current user, so no administrator password is needed.
Unicode true
SetCompressor /SOLID lzma
!include MUI2.nsh
!include x64.nsh
!include nsDialogs.nsh
!include LogicLib.nsh
!include WinMessages.nsh

Var Choice   ; keep, import or new
Var HasData
Var OldCopy
Var Shop
Var Till
Var Person
Var Email
Var Password
Var Password2
Var Problem
Var C1
Var C2
Var C3
Var C4
Var C5

!define UNINSTALL "Software\Microsoft\Windows\CurrentVersion\Uninstall\LiquorStore"

Name "Liquor Store"
BrandingText "Liquor Store ${VERSION}"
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
!define MUI_WELCOMEFINISHPAGE_BITMAP "${SIDE}"
!define MUI_UNWELCOMEFINISHPAGE_BITMAP "${SIDE}"
!define MUI_ABORTWARNING
!define MUI_WELCOMEPAGE_TEXT "This installs Liquor Store ${VERSION} on this computer.$\r$\n$\r$\nEverything it needs is included, and it works with no internet connection.$\r$\n$\r$\nYou will be asked a few questions, and then everything is set up for you."
!define MUI_FINISHPAGE_RUN "$INSTDIR\Liquor Store.exe"
!define MUI_FINISHPAGE_RUN_TEXT "Open Liquor Store"
!insertmacro MUI_PAGE_WELCOME
Page custom DataPage DataPageLeave
Page custom ShopPage ShopPageLeave
Page custom AccountPage AccountPageLeave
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
  StrCpy $Shop "${SHOP_NAME}"
  StrCpy $Till "${TILL}"
  StrCpy $OldCopy "${OLD_COPY}"
  StrCpy $Choice "new"
  ${If} $OldCopy != ""
  ${AndIf} ${FileExists} "$OldCopy\database\database.sqlite"
    StrCpy $Choice "import"
  ${EndIf}
  ${If} ${FileExists} "$LOCALAPPDATA\LiquorStore\database.sqlite"
    StrCpy $HasData "yes"
    StrCpy $Choice "keep" ; an update must never replace the data unless asked
  ${EndIf}
  ${If} ${Silent}
    StrCpy $Choice "keep"
  ${EndIf}
FunctionEnd

; ---- Which data?
Function DataPage
  !insertmacro MUI_HEADER_TEXT "Your shop data" "Choose what this computer should start with."
  nsDialogs::Create 1018
  Pop $0
  ${NSD_CreateRadioButton} 0 0u 100% 12u "Bring in my products, sales and users from an older copy"
  Pop $C1
  ${NSD_CreateText} 12u 15u 215u 13u "$OldCopy"
  Pop $C2
  ${NSD_CreateBrowseButton} 232u 14u 60u 15u "Browse..."
  Pop $C3
  ${NSD_OnClick} $C3 BrowseOld
  ${NSD_CreateLabel} 12u 31u 280u 18u "Choose the main folder of the old system. It is only copied, never changed."
  Pop $0
  ${NSD_CreateRadioButton} 0 56u 100% 12u "Start a new, empty shop"
  Pop $C4
  ${If} $HasData == "yes"
    ${NSD_CreateRadioButton} 0 76u 100% 12u "Keep the data already in Liquor Store on this computer (update only)"
    Pop $C5
    ${NSD_CreateLabel} 12u 94u 280u 26u "If you choose one of the others, the data already here is moved to the backups folder."
    Pop $0
  ${Else}
    StrCpy $C5 0
  ${EndIf}
  ${If} $Choice == "import"
    ${NSD_Check} $C1
  ${ElseIf} $Choice == "keep"
    ${NSD_Check} $C5
  ${Else}
    ${NSD_Check} $C4
  ${EndIf}
  nsDialogs::Show
FunctionEnd

Function BrowseOld
  nsDialogs::SelectFolderDialog "Main folder of the old system" "$OldCopy"
  Pop $0
  ${If} $0 != error
    ${NSD_SetText} $C2 $0
    ${NSD_Check} $C1
    ${NSD_Uncheck} $C4
    ${If} $C5 != 0
      ${NSD_Uncheck} $C5
    ${EndIf}
  ${EndIf}
FunctionEnd

Function DataPageLeave
  ${NSD_GetText} $C2 $OldCopy
  StrCpy $Choice "new"
  ${NSD_GetState} $C1 $0
  ${If} $0 == ${BST_CHECKED}
    StrCpy $Choice "import"
    ${IfNot} ${FileExists} "$OldCopy\database\database.sqlite"
      MessageBox MB_ICONEXCLAMATION "There is no shop data in that folder. Choose the main folder of the old system, the one that has a folder called $\"database$\" in it."
      Abort
    ${EndIf}
  ${EndIf}
  ${If} $C5 != 0
    ${NSD_GetState} $C5 $0
    ${If} $0 == ${BST_CHECKED}
      StrCpy $Choice "keep"
    ${EndIf}
  ${EndIf}
FunctionEnd

; ---- Shop name and till
Function ShopPage
  ${If} $Choice == "keep"
    Abort
  ${EndIf}
  !insertmacro MUI_HEADER_TEXT "Your shop" "You can change these later under Settings."
  nsDialogs::Create 1018
  Pop $0
  ${NSD_CreateLabel} 0 0u 100% 10u "Shop name (printed on receipts)"
  Pop $0
  ${NSD_CreateText} 0 12u 220u 13u "$Shop"
  Pop $C1
  ${NSD_CreateLabel} 0 36u 100% 10u "M-Pesa till number (leave empty if you don't have one yet)"
  Pop $0
  ${NSD_CreateNumber} 0 48u 100u 13u "$Till"
  Pop $C2
  ${NSD_SetFocus} $C1
  nsDialogs::Show
FunctionEnd

Function ShopPageLeave
  ${NSD_GetText} $C1 $Shop
  ${NSD_GetText} $C2 $Till
  ${If} $Shop == ""
    MessageBox MB_ICONEXCLAMATION "Type the name of your shop."
    Abort
  ${EndIf}
  StrLen $0 $Till
  ${If} $Till != ""
    ${If} $0 < 5
    ${OrIf} $0 > 8
      MessageBox MB_ICONEXCLAMATION "A till number has 5 to 8 digits."
      Abort
    ${EndIf}
  ${EndIf}
FunctionEnd

; ---- The owner's sign-in, only for a new shop. Old data brings its own users.
Function AccountPage
  ${If} $Choice != "new"
    Abort
  ${EndIf}
  !insertmacro MUI_HEADER_TEXT "Your sign-in" "You are the administrator. You can add cashiers later under Users."
  nsDialogs::Create 1018
  Pop $0
  ${NSD_CreateLabel} 0 0u 100% 10u "Your full name"
  Pop $0
  ${NSD_CreateText} 0 11u 220u 13u "$Person"
  Pop $C1
  ${NSD_CreateLabel} 0 30u 100% 10u "Your email (you sign in with it)"
  Pop $0
  ${NSD_CreateText} 0 41u 220u 13u "$Email"
  Pop $C2
  ${NSD_CreateLabel} 0 60u 140u 10u "Password (at least 8 characters)"
  Pop $0
  ${NSD_CreatePassword} 0 71u 140u 13u "$Password"
  Pop $C3
  ${NSD_CreateLabel} 150u 60u 140u 10u "Repeat the password"
  Pop $0
  ${NSD_CreatePassword} 150u 71u 140u 13u "$Password2"
  Pop $C4
  ${NSD_CreateLabel} 0 94u 100% 20u "Write the password down and keep it safe. It can't be sent to you if you forget it."
  Pop $0
  ${NSD_SetFocus} $C1
  nsDialogs::Show
FunctionEnd

Function AccountPageLeave
  ${NSD_GetText} $C1 $Person
  ${NSD_GetText} $C2 $Email
  ${NSD_GetText} $C3 $Password
  ${NSD_GetText} $C4 $Password2
  StrCpy $Problem ""
  StrLen $0 $Password
  ${If} $Person == ""
    StrCpy $Problem "Type your full name."
  ${ElseIf} $0 < 8
    StrCpy $Problem "The password needs at least 8 characters."
  ${ElseIf} $Password S!= $Password2
    StrCpy $Problem "The two passwords are not the same."
  ${EndIf}
  ; something@something
  StrCpy $1 0
  StrCpy $3 ""
  ${Do}
    StrCpy $2 $Email 1 $1
    ${If} $2 == "@"
    ${AndIf} $1 > 0
      StrCpy $3 "yes"
    ${EndIf}
    IntOp $1 $1 + 1
  ${LoopUntil} $2 == ""
  StrCpy $2 $Email "" -1
  ${If} $Problem == ""
    ${If} $3 != "yes"
    ${OrIf} $2 == "@"
      StrCpy $Problem "Type your email address, like name@gmail.com."
    ${EndIf}
  ${EndIf}
  ${If} $Problem != ""
    MessageBox MB_ICONEXCLAMATION "$Problem"
    Abort
  ${EndIf}
FunctionEnd

!macro Tell NAME VALUE
  System::Call 'kernel32::SetEnvironmentVariable(t "${NAME}", t "${VALUE}")'
!macroend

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
  ${If} $Choice != "keep"
    DetailPrint "Setting up your shop..."
    Call SetUpShop
  ${EndIf}
SectionEnd

; Hands the answers to the app through this process only. Nothing typed is written to a file or the registry.
Function SetUpShop
  ${If} $Choice == "new"
  ${AndIf} $HasData == "yes"
    CreateDirectory "$LOCALAPPDATA\LiquorStore\backups"
    System::Call 'kernel32::GetTickCount()i.r0'
    Rename "$LOCALAPPDATA\LiquorStore\database.sqlite" "$LOCALAPPDATA\LiquorStore\backups\before-new-shop-$0.sqlite"
  ${EndIf}
  !insertmacro Tell LIQUOR_DATA_DIR "$LOCALAPPDATA\LiquorStore"
  !insertmacro Tell LIQUOR_RUNTIME "$INSTDIR\runtime"
  !insertmacro Tell LIQUOR_SETUP_SHOP "$Shop"
  !insertmacro Tell LIQUOR_SETUP_TILL "$Till"
  ${If} $Choice == "import"
    !insertmacro Tell LIQUOR_SETUP_IMPORT "$OldCopy"
  ${Else}
    !insertmacro Tell LIQUOR_SETUP_NAME "$Person"
    !insertmacro Tell LIQUOR_SETUP_EMAIL "$Email"
    !insertmacro Tell LIQUOR_SETUP_PASSWORD "$Password"
  ${EndIf}
  CreateDirectory "$LOCALAPPDATA\LiquorStore"
  SetOutPath "$INSTDIR\www"
  nsExec::ExecToStack '"$INSTDIR\runtime\php.exe" -c "$INSTDIR\runtime\php.ini" "$INSTDIR\prepare.php"'
  Pop $0
  Pop $1
  SetOutPath "$INSTDIR"
  ; The app is started from here at the end, so forget the answers first.
  System::Call 'kernel32::SetEnvironmentVariable(t "LIQUOR_SETUP_SHOP", p 0)'
  System::Call 'kernel32::SetEnvironmentVariable(t "LIQUOR_SETUP_IMPORT", p 0)'
  System::Call 'kernel32::SetEnvironmentVariable(t "LIQUOR_SETUP_PASSWORD", p 0)'
  StrCpy $Password ""
  StrCpy $Password2 ""
  ${If} $0 != 0
    MessageBox MB_ICONEXCLAMATION "Liquor Store is installed, but your shop could not be set up:$\r$\n$\r$\n$1$\r$\nRun the installer again, or open Liquor Store and fill in the details there."
  ${EndIf}
FunctionEnd

Section Uninstall
  !insertmacro CloseApp
  !insertmacro RemoveProgram
  Delete "$INSTDIR\Uninstall.exe"
  RMDir "$INSTDIR"
  Delete "$DESKTOP\Liquor Store.lnk"
  Delete "$SMPROGRAMS\Liquor Store.lnk"
  DeleteRegKey HKCU "${UNINSTALL}"
SectionEnd
