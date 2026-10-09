# LuminaFlags: Feature Flags & Remote Config em PHP puro

LuminaFlags é um servidor de *feature flags* e *remote config* feito **sem Composer** e **sem frameworks**, usando apenas PHP e SQLite. 
Ideal para aprendizado e para projetos pequenos que precisam ligar/desligar recursos em produção por ambiente (ex.: `dev`, `staging`, `prod`) sem novas deploys.

## ✨ Recursos
- API REST:
  - `GET /api/flags?env=prod`
  - `GET /api/flags/{key}?env=prod`
- Painel administrativo completo (login, CSRF, CRUD)
- Tipos: `boolean`, `number`, `string`, `json`
- SQLite embutido (sem serviços externos)
- Código ultra didático: organizado, comentado e seguro

## 🚀 Rodando localmente
```bash
php -S 127.0.0.1:8080 -t public
```
Acesse `http://127.0.0.1:8080/`

**Login padrão**:  
- Usuário: `admin@local`  
- Senha: `admin123`  
> Altere em `config/config.php`.

## 🧭 Endpoints
- `GET /api/flags?env=<env>` → lista flags do ambiente (`default` se omitido)
- `GET /api/flags/{key}?env=<env>` → obtém valor resolvido da flag

**Exemplo:**
```bash
curl "http://127.0.0.1:8080/api/flags?env=default"
curl "http://127.0.0.1:8080/api/flags/checkout_new?env=prod"
```

## 🗂 Estrutura
```
app/           # Código-fonte (DB, Auth, Repo, Views)
config/        # Configurações (login, app)
data/          # Banco SQLite (auto-criado)
public/        # Front-Controller (index.php) e assets
scripts/       # Utilitários (init_db.php)
```

## 🔒 Segurança implementada
- Sessão e regeneração de ID após login
- Senha com `password_hash()`/`password_verify()`
- CSRF token em formulários
- Sanitização de entrada e saída
- Prepared statements no SQLite

## 🧑‍💻 Autor
MicDog (Michael Douglas)

## 📄 Licença
MIT. Veja [LICENSE](LICENSE).
