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

Google Cloud Shell provides authenticated port forwarding.

The generated URL only works for users authenticated with the Google account that owns the Cloud Shell session. Anyone opening the URL without authentication will be redirected to Google's sign-in page.

This makes it convenient for securely accessing your personal upload server during development and testing.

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

## ⚠️ Disclaimer

**GCloud-Drop is intended for personal development, testing, and experimentation inside your own Google Cloud Shell environment.**

It is **not** designed or hardened for deployment on public-facing servers.

Although Google Cloud Shell protects access through authenticated port forwarding, deploying this application on an unrestricted web server could allow arbitrary file uploads and consume server storage.

If you intend to expose an upload server publicly, additional security measures such as authentication, file validation, upload limits, rate limiting, and malware scanning should be implemented.

---

## License

MIT License

---

Made with ❤️ by **Aryan Giri**

GitHub: https://github.com/giriaryan694-a11y
