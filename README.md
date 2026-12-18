# Tixaline — WordPress Block Theme (FSE)

Tema WordPress Full Site Editing (Block Theme com `theme.json` v3) desenvolvido para a streamer e influenciadora digital **Tixaline**, sem page builders e sem jQuery.

## Estrutura de Arquivos

```text
tixaline-theme/
├── assets/
│   ├── css/
│   │   ├── editor.css
│   │   └── main.css
│   ├── fonts/
│   │   └── README.txt          # Onde colocar os .woff2 self-hosted
│   ├── images/
│   │   ├── avatar-placeholder.svg
│   │   └── streamer-placeholder.svg
│   └── js/
│       ├── background.js       # Malha animada leve (Home + /redes)
│       ├── main.js             # Reveal, stagger, share, modal QR, cliques
│       └── qrcode.js           # Gerador QR Code SVG puro (sem libs)
├── inc/
│   ├── background.php          # Injeção única do background em wp_body_open
│   ├── block-redes.php         # Bloco dinâmico tixaline/redes-hub
│   ├── click-tracker.php       # REST endpoint contador de cliques (só admin)
│   ├── cpt-rede.php            # CPT "Rede", metaboxes, colunas e seed inicial
│   ├── enqueue.php             # Enfileiramento leve sem jQuery
│   ├── live-status.php         # Checagem Twitch/Kick com cache transient (60–120s)
│   ├── seo.php                 # Meta description e Open Graph em pt_BR
│   ├── settings.php            # Aparência → Configurações Tixaline
│   ├── setup.php               # Setup FSE e criação automática inicial
│   └── svg-icons.php           # Biblioteca de ícones SVG consistentes
├── parts/
│   ├── footer.html
│   └── header.html
├── patterns/
│   ├── home-cta.php
│   ├── home-hero.php
│   ├── home-sobre.php
│   └── redes-hub.php
├── templates/
│   ├── 404.html
│   ├── front-page.html
│   ├── index.html
│   ├── page-redes.html
│   ├── page.html
│   └── single.html
├── functions.php
├── style.css
└── theme.json
```

## Instalação rápida

1. Coloque a pasta `tixaline-theme` em `wp-content/themes/tixaline-theme/`.
2. Acesse **Aparência → Temas** e ative **Tixaline**.
3. Ao ativar, o tema cria automaticamente:
   - A página `/redes` com o template **Página de Redes (Hub)**.
   - As 8 redes iniciais (**Twitch, Kick, YouTube, Instagram, TikTok, X, PixGG e Discord**) no menu **Redes (/redes)** do painel.
4. (Opcional) Em **Configurações → Links Permanentes**, selecione **Nome do post** e clique em **Salvar alterações** para garantir a rota `/redes`.

## Como editar textos, imagens e links

- **Homepage, Header e Footer:** acesse **Aparência → Editor** (Site Editor). Clique diretamente em qualquer texto, botão ou na imagem do Hero para substituir pelo PNG/GIF da streamer com fundo transparente.
- **Links da página `/redes`:** acesse **Redes (/redes)** no menu lateral do painel. Edite URL, descrição curta, ícone SVG, grupo (`Lives`, `Redes sociais`, `Apoie`, `Comunidade`), destaque no topo, ordem (`Atributos da página → Ordem`) e status (Ativo/Inativo). Os cliques de cada link ficam visíveis somente na coluna **Cliques** do admin.
- **Avatar, `@tixaline_`, selo AO VIVO (Twitch/Kick) e SEO:** acesse **Aparência → Configurações Tixaline**.
