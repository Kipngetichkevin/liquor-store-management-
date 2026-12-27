/*
 * Liquor Store.exe — starts the app on this PC and lives in the notification area.
 *
 *   program folder   runtime\ (PHP), www\ (the Laravel app)
 *   data folder      %LOCALAPPDATA%\LiquorStore (settings, database, pictures, logs, backups)
 *
 * The server listens on 127.0.0.1 only, so nothing else on the network can reach it.
 */
#include <winsock2.h>
#include <windows.h>
#include <shellapi.h>
#include <shlobj.h>
#include <stdio.h>
#include <wchar.h>

#define PORT 8391
#define URL L"http://127.0.0.1:8391/login"
#define TITLE L"Liquor Store"
#define WM_TRAY (WM_APP + 1)
#define PATH_LEN 1024
enum { ID_OPEN = 1, ID_DATA, ID_EXIT, TIMER_SERVER = 1, TIMER_SHEET };

static WCHAR root[PATH_LEN], data[PATH_LEN];
static HANDLE job, server, sheet;
static NOTIFYICONDATAW tray;
static UINT taskbarCreated;

static void fail(const WCHAR *message)
{
    WCHAR text[2 * PATH_LEN];
    swprintf(text, 2 * PATH_LEN, L"%ls\n\nDetails are in:\n%ls\\logs", message, data);
    MessageBoxW(NULL, text, TITLE, MB_ICONERROR | MB_SETFOREGROUND);
}

/* Run runtime\php.exe with no window. Output goes to logs\<log>. */
static HANDLE php(const WCHAR *args, const WCHAR *dir, const WCHAR *log)
{
    WCHAR cmd[4 * PATH_LEN], cwd[PATH_LEN], out[PATH_LEN];
    SECURITY_ATTRIBUTES inherit = { sizeof inherit, NULL, TRUE };
    STARTUPINFOW si = { sizeof si };
    PROCESS_INFORMATION pi;

    swprintf(cmd, 4 * PATH_LEN, L"\"%ls\\runtime\\php.exe\" -c \"%ls\\runtime\\php.ini\" %ls", root, root, args);
    swprintf(cwd, PATH_LEN, L"%ls\\www%ls", root, dir);
    if (log) swprintf(out, PATH_LEN, L"%ls\\logs\\%ls", data, log);

    HANDLE file = CreateFileW(log ? out : L"NUL", GENERIC_WRITE, FILE_SHARE_READ | FILE_SHARE_WRITE,
                              &inherit, log ? CREATE_ALWAYS : OPEN_EXISTING, FILE_ATTRIBUTE_NORMAL, NULL);
    HANDLE in = CreateFileW(L"NUL", GENERIC_READ, FILE_SHARE_READ | FILE_SHARE_WRITE, &inherit, OPEN_EXISTING, 0, NULL);
    si.dwFlags = STARTF_USESTDHANDLES;
    si.hStdInput = in;
    si.hStdOutput = si.hStdError = file;

    BOOL ok = CreateProcessW(NULL, cmd, NULL, NULL, TRUE, CREATE_NO_WINDOW | CREATE_SUSPENDED, NULL, cwd, &si, &pi);
    CloseHandle(file);
    CloseHandle(in);
    if (!ok) return NULL;

    AssignProcessToJobObject(job, pi.hProcess); /* PHP stops whenever this program stops */
    ResumeThread(pi.hThread);
    CloseHandle(pi.hThread);
    return pi.hProcess;
}

static BOOL portOpen(void)
{
    struct sockaddr_in address = { 0 };
    SOCKET s = socket(AF_INET, SOCK_STREAM, 0);
    address.sin_family = AF_INET;
    address.sin_port = htons(PORT);
    address.sin_addr.s_addr = htonl(INADDR_LOOPBACK);
    BOOL open = connect(s, (struct sockaddr *)&address, sizeof address) == 0;
    closesocket(s);
    return open;
}

static BOOL running(HANDLE process)
{
    return process && WaitForSingleObject(process, 0) == WAIT_TIMEOUT;
}

static BOOL startServer(void)
{
    if (server) CloseHandle(server);
    server = php(L"-S 127.0.0.1:8391 ..\\vendor\\laravel\\framework\\src\\Illuminate\\Foundation\\resources\\server.php",
                 L"\\public", NULL);

    for (int i = 0; i < 150 && running(server); i++) {
        if (portOpen()) return TRUE;
        Sleep(100);
    }
    return FALSE;
}

static void openApp(void)
{
    /* Its own window in Edge; otherwise whatever browser the person uses. */
    if ((INT_PTR)ShellExecuteW(NULL, L"open", L"msedge.exe", L"--app=" URL, NULL, SW_SHOWNORMAL) <= 32)
        ShellExecuteW(NULL, L"open", URL, NULL, NULL, SW_SHOWNORMAL);
}

static void showMenu(HWND window)
{
    POINT p;
    HMENU menu = CreatePopupMenu();
    AppendMenuW(menu, MF_STRING, ID_OPEN, L"Open Liquor Store");
    AppendMenuW(menu, MF_STRING, ID_DATA, L"Open data and backups folder");
    AppendMenuW(menu, MF_SEPARATOR, 0, NULL);
    AppendMenuW(menu, MF_STRING, ID_EXIT, L"Close Liquor Store");
    SetMenuDefaultItem(menu, ID_OPEN, FALSE);
    GetCursorPos(&p);
    SetForegroundWindow(window);
    TrackPopupMenu(menu, TPM_RIGHTBUTTON, p.x, p.y, 0, window, NULL);
    DestroyMenu(menu);
}

static LRESULT CALLBACK proc(HWND window, UINT message, WPARAM w, LPARAM l)
{
    if (message == taskbarCreated && taskbarCreated) {
        Shell_NotifyIconW(NIM_ADD, &tray);
        return 0;
    }

    switch (message) {
    case WM_TRAY:
        if (l == WM_LBUTTONUP) openApp();
        if (l == WM_RBUTTONUP) showMenu(window);
        return 0;
    case WM_COMMAND:
        if (LOWORD(w) == ID_OPEN) openApp();
        if (LOWORD(w) == ID_DATA) ShellExecuteW(NULL, L"open", data, NULL, NULL, SW_SHOWNORMAL);
        if (LOWORD(w) == ID_EXIT) DestroyWindow(window);
        return 0;
    case WM_TIMER:
        if (w == TIMER_SERVER && !running(server)) startServer();
        if (w == TIMER_SHEET && !running(sheet)) { /* on its own, so the till never waits for Google */
            if (sheet) CloseHandle(sheet);
            sheet = php(L"artisan sheet:sync", L"", L"google-sheet.log");
        }
        return 0;
    case WM_DESTROY:
        Shell_NotifyIconW(NIM_DELETE, &tray);
        PostQuitMessage(0);
        return 0;
    }
    return DefWindowProcW(window, message, w, l);
}

int WINAPI wWinMain(HINSTANCE instance, HINSTANCE previous, PWSTR args, int show)
{
    (void)previous; (void)args; (void)show;
    WCHAR value[2 * PATH_LEN];
    WSADATA wsa;
    MSG msg;

    CreateMutexW(NULL, FALSE, L"LiquorStoreRunning");
    if (GetLastError() == ERROR_ALREADY_EXISTS) {
        openApp();
        return 0;
    }

    GetModuleFileNameW(NULL, root, PATH_LEN);
    *wcsrchr(root, L'\\') = 0;
    SHGetFolderPathW(NULL, CSIDL_LOCAL_APPDATA, NULL, 0, data);
    wcscat(data, L"\\LiquorStore");
    CreateDirectoryW(data, NULL);
    swprintf(value, 2 * PATH_LEN, L"%ls\\logs", data);
    CreateDirectoryW(value, NULL);

    SetEnvironmentVariableW(L"LIQUOR_DATA_DIR", data);
    swprintf(value, 2 * PATH_LEN, L"%ls\\runtime", root);
    SetEnvironmentVariableW(L"LIQUOR_RUNTIME", value);

    JOBOBJECT_EXTENDED_LIMIT_INFORMATION limits = { 0 };
    limits.BasicLimitInformation.LimitFlags = JOB_OBJECT_LIMIT_KILL_ON_JOB_CLOSE;
    job = CreateJobObjectW(NULL, NULL);
    SetInformationJobObject(job, JobObjectExtendedLimitInformation, &limits, sizeof limits);
    WSAStartup(MAKEWORD(2, 2), &wsa);

    if (portOpen()) {
        fail(L"Another program on this PC is already using port 8391, which Liquor Store needs. Close it and try again.");
        return 1;
    }

    DWORD code = 1;
    HANDLE prepare = php(L"..\\prepare.php", L"", L"startup.log");
    if (prepare) {
        WaitForSingleObject(prepare, INFINITE);
        GetExitCodeProcess(prepare, &code);
        CloseHandle(prepare);
    }
    if (code != 0) {
        fail(L"Liquor Store could not prepare its database.");
        return 1;
    }
    if (!startServer()) {
        fail(L"Liquor Store could not start.");
        return 1;
    }

    WNDCLASSW class = { 0 };
    class.lpfnWndProc = proc;
    class.hInstance = instance;
    class.lpszClassName = L"LiquorStoreTray";
    RegisterClassW(&class);
    HWND window = CreateWindowW(L"LiquorStoreTray", TITLE, 0, 0, 0, 0, 0, NULL, NULL, instance, NULL);

    taskbarCreated = RegisterWindowMessageW(L"TaskbarCreated");
    tray.cbSize = sizeof tray;
    tray.hWnd = window;
    tray.uID = 1;
    tray.uFlags = NIF_ICON | NIF_TIP | NIF_MESSAGE;
    tray.uCallbackMessage = WM_TRAY;
    tray.hIcon = LoadIconW(instance, MAKEINTRESOURCEW(1));
    wcscpy(tray.szTip, L"Liquor Store is running");
    Shell_NotifyIconW(NIM_ADD, &tray);
    SetTimer(window, TIMER_SERVER, 5000, NULL);
    SetTimer(window, TIMER_SHEET, 60 * 1000, NULL);

    openApp();

    while (GetMessageW(&msg, NULL, 0, 0) > 0) {
        TranslateMessage(&msg);
        DispatchMessageW(&msg);
    }
    CloseHandle(job); /* stops PHP */
    return 0;
}
