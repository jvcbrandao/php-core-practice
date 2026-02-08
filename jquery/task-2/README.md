# Debug PHP com Insomnia + Xdebug (passo a passo)

Este projeto faz requisição para `http://localhost:8000/validarDados.php` e o problema era: **o breakpoint no PHP não parava**.

## 1. Como detectar o problema

## Sintoma
- A requisição no Insomnia retorna resposta normalmente.
- O breakpoint em `validarDados.php` nunca é atingido.

## Hipóteses mais comuns
1. A URL não está chegando no arquivo PHP correto.
2. Existe mais de um servidor PHP na mesma porta.
3. O Xdebug não está carregado no PHP que atende a requisição.
4. IDE não está escutando na mesma porta do Xdebug.

## Checklist de diagnóstico (Windows / PowerShell)

1. Confirmar que a URL responde:
```powershell
Invoke-WebRequest -Uri "http://localhost:8000/validarDados.php" -Method GET -UseBasicParsing
```

2. Ver quem está escutando na porta `8000`:
```powershell
Get-NetTCPConnection -LocalPort 8000 -State Listen | Select-Object LocalAddress,LocalPort,OwningProcess
```

3. Descobrir o processo dono da porta:
```powershell
Get-Process -Id <PID>
Get-CimInstance Win32_Process -Filter "ProcessId=<PID>" | Select-Object ProcessId,ExecutablePath,CommandLine
```

4. Ver qual `php.ini` esse PHP usa:
```powershell
& "CAMINHO_DO_PHP_EXE" --ini
```

5. Confirmar se Xdebug está carregado:
```powershell
& "CAMINHO_DO_PHP_EXE" -r "var_dump(extension_loaded('xdebug'));"
```

Se retornar `bool(false)`, o breakpoint nunca vai funcionar.

## 2. Causa encontrada neste projeto

1. Havia **mais de um processo PHP** tentando usar `localhost:8000`.
2. O PHP que respondia a requisição era o do Herd (`php84`).
3. O Xdebug **não estava carregado** nesse PHP.

## 3. Como resolver (passo a passo)

## Passo 1: editar o `php.ini` do PHP que atende a porta 8000

No seu caso, o arquivo foi:
- `C:\Users\frusc\.config\herd\bin\php84\php.ini`

Adicionar ao final:

```ini
[xdebug]
zend_extension="C:\Program Files\Herd\resources\app.asar.unpacked\resources\bin\xdebug\xdebug-8.4.dll"
xdebug.mode=debug
xdebug.start_with_request=yes
xdebug.client_host=127.0.0.1
xdebug.client_port=9003
xdebug.log_level=0
```

## Passo 2: parar servidores antigos e subir só um servidor PHP

```powershell
Get-CimInstance Win32_Process |
  Where-Object { $_.ExecutablePath -match 'php\.exe$' -and $_.CommandLine -like '*-S localhost:8000*' } |
  Select-Object -ExpandProperty ProcessId |
  ForEach-Object { Stop-Process -Id $_ -Force }

Start-Process -FilePath "C:\Users\frusc\.config\herd\bin\php84\php.exe" `
  -ArgumentList "-S localhost:8000 -t ." `
  -WorkingDirectory "c:\Users\frusc\OneDrive\Área de Trabalho\Programador\Abrasel\Revisando\jquery\task-2"
```

## Passo 3: confirmar que Xdebug está ativo

```powershell
& "C:\Users\frusc\.config\herd\bin\php84\php.exe" -v
& "C:\Users\frusc\.config\herd\bin\php84\php.exe" -r "var_dump(extension_loaded('xdebug'));"
& "C:\Users\frusc\.config\herd\bin\php84\php.exe" -i | Select-String -Pattern "xdebug.mode|xdebug.start_with_request|xdebug.client_host|xdebug.client_port"
```

Esperado:
- `with Xdebug ...`
- `bool(true)`
- `xdebug.mode => debug`
- `xdebug.start_with_request => yes`
- `xdebug.client_port => 9003`

## Passo 4: configurar o VS Code para escutar Xdebug

Criar/usar `.vscode/launch.json`:

```json
{
  "version": "0.2.0",
  "configurations": [
    {
      "name": "Listen for Xdebug",
      "type": "php",
      "request": "launch",
      "port": 9003
    }
  ]
}
```

No VS Code:
1. Abrir painel `Run and Debug`.
2. Selecionar `Listen for Xdebug`.
3. Clicar em iniciar (F5).

## Passo 5: testar no Insomnia

Enviar `POST` para:
- `http://localhost:8000/validarDados.php`

Body (`x-www-form-urlencoded`):
- `tipoDado=cpf`
- `data=52998224725`

Com o VS Code escutando, o breakpoint em `validarDados.php` deve parar.

## 4. Validação rápida pós-correção

1. Existe só um processo ouvindo `8000`.
2. Esse processo é o mesmo PHP configurado com Xdebug.
3. `extension_loaded('xdebug')` retorna `true`.
4. VS Code está em `Listen for Xdebug` na porta `9003`.
5. Requisição do Insomnia aciona o breakpoint.

## 5. Erros comuns e como evitar

1. Alterar o `php.ini` errado:
- Sempre use `php --ini` do mesmo executável que está atendendo a porta.

2. Dois servidores na mesma porta:
- Sempre pare processos antigos antes de subir novo servidor.

3. Porta divergente entre IDE e Xdebug:
- Se `xdebug.client_port=9003`, o `launch.json` também deve usar `9003`.

4. IDE não estava em modo escuta:
- Breakpoint só para se o listener estiver ativo antes da requisição.
