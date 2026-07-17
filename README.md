# GCloud-Drop

> Lightweight PHP file upload server for **Google Cloud Shell**.

**Made By Aryan Giri** | **giriaryan694-a11y**

GCloud-Drop is a single-file PHP application that makes transferring files to your Google Cloud Shell instance simple. It features a modern responsive interface, storage statistics, and is designed for quick development and testing workflows.

> **Designed specifically for Google Cloud Shell.**

---

## ✨ Features

- 📤 Upload files of any extension
- 📦 Large file support (depends on PHP configuration)
- 📱 Mobile-friendly responsive UI
- 💾 Shows Total, Used, and Free storage
- 📂 Automatically creates the `uploads/` directory
- 📄 Displays uploaded files
- 🎨 Modern clean interface
- ☁️ Works with Google Cloud Shell Web Preview

---

# Quick Start

## Clone

```bash
git clone https://github.com/giriaryan694-a11y/GCloud-Drop.git
cd GCloud-Drop
```

or simply upload the files to Cloud Shell.

---

## Start the server

Using `php.ini`:

```bash
php -c php.ini -S 0.0.0.0:8080
```

Then open:

```bash
echo "🌐 https://8080-${WEB_HOST}"
```

---

### Without php.ini

```bash
php \
-d upload_max_filesize=8192M \
-d post_max_size=8192M \
-d max_execution_time=7200 \
-d display_errors=Off \
-S 0.0.0.0:8080
```

---

## File Storage

Uploaded files are automatically saved in:

```text
uploads/
```

The directory is created automatically if it doesn't exist.

---

## Why Google Cloud Shell?

GCloud-Drop is designed to be used with **Google Cloud Shell's built-in authenticated port forwarding**.

Start the server:

```bash
php -c php.ini -S 0.0.0.0:8080
```

Then obtain your private Cloud Shell URL:

```bash
echo "🌐 https://8080-${WEB_HOST}"
```

The generated URL is protected by Google authentication. Users must be signed in with the appropriate Google account before they can access your Cloud Shell service.

### ⚠️ Do NOT use public tunneling services

Avoid exposing this application through services such as:

- Cloudflare Tunnel
- ngrok
- localhost.run
- Any other public tunnel or reverse proxy

Doing so may expose your upload server to anyone who obtains the public URL, allowing unrestricted file uploads and unnecessary storage consumption.

Google Cloud Shell's authenticated port forwarding is the recommended and intended way to use this project.

---

## Disclaimer

GCloud-Drop is provided as a lightweight utility for **personal development, testing, and experimentation** on your own Google Cloud Shell instance.

By using this project, you acknowledge that you understand the risks associated with running a file upload service. You are solely responsible for how and where you deploy it.

The developer **is not responsible** for any data loss, misuse, unauthorized access, or damages resulting from the use or deployment of this software.
---


## Notes

- Upload size depends on:
  - `upload_max_filesize`
  - `post_max_size`
  - Available Cloud Shell storage
- No application-level file type restrictions.
- Storage statistics are shown directly in the interface.
- Optimized for desktop and mobile browsers.

---

## License

MIT License

---

Made with ❤️ by **Aryan Giri**

GitHub: https://github.com/giriaryan694-a11y
