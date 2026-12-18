# JONMELT Creamery static website

This static version recreates the JONMELT Creamery storefront using the original logo and flavour images. It includes the 24 flavours, the 13 products and their seeded prices, category browsing, flavour/product search, image gallery, and the original homepage, About, and Contact information.

## Publish with GitHub Pages

1. Keep `index.html` in the repository root.
2. Keep the original `assets` directory next to `index.html`, including `assets/logo.png` and `assets/flavours/`.
3. Push the project to GitHub.
4. In the repository, open **Settings → Pages**.
5. Under **Build and deployment**, choose **Deploy from a branch**, select the branch containing the site and the **/(root)** folder, then save.
6. Open the published URL shown in the Pages settings.

The page uses relative image paths, so it can also be opened locally or hosted at a GitHub Pages project URL.

## Static-site limitations

GitHub Pages does not run the original PHP/MySQL application. This page does not connect to a database and does not provide sign-in, checkout, order processing, delivery booking, admin/customer tools, contact-message submission, or newsletter storage. Catalog controls and image previews are for browsing only; the page identifies unavailable submissions and ordering rather than implying they succeeded.
