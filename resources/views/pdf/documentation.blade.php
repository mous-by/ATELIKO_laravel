<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Documentation ATELIKO</title>
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; margin: 30px; }
        h1 { text-align: center; color: #0d6efd; font-size: 26px; margin-bottom: 6px; }
        h2.subtitle { text-align: center; color: #666; font-size: 14px; font-weight: normal; margin-bottom: 30px; }
        .doc-h { font-weight: bold; margin-top: 30px; margin-bottom: 10px; font-size: 17px; color: #1e40af; border-bottom: 2px solid #ddd; padding-bottom: 6px; }
        .doc-h i { display: none; }
        .doc-p { font-size: 13px; margin-bottom: 8px; }

        .doc-legend { background: #eef5ff; border: 1px solid #c7ddfb; border-radius: 6px; padding: 12px 16px; margin-bottom: 20px; }
        .doc-legend-demo { display: inline-block; vertical-align: middle; margin-right: 14px; }
        .doc-legend-badge { display: inline-block; width: 26px; height: 26px; line-height: 26px; text-align: center; border-radius: 50%; background: #ff9500; color: #fff; font-weight: bold; font-size: 12px; }
        .doc-legend-arrow { display: inline-block; width: 0; height: 0; border-top: 7px solid transparent; border-bottom: 7px solid transparent; border-left: 12px solid #ff3b30; margin: 0 4px; vertical-align: middle; }
        .doc-legend-box { border: 2px solid #ff3b30; border-radius: 4px; padding: 2px 8px; font-weight: bold; font-size: 11px; }
        .doc-legend-text { font-size: 12px; }

        .doc-toc { background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 6px; padding: 12px 16px; margin-bottom: 20px; }
        .doc-toc-title { font-weight: bold; text-transform: uppercase; font-size: 11px; letter-spacing: 1px; margin-bottom: 8px; color: #2563eb; }
        .doc-module-nav a { display: inline-block; width: 30%; margin: 4px 1%; font-size: 11px; text-decoration: none; color: #1e3a8a; border: 1px solid #c7d2fe; border-radius: 4px; padding: 6px 4px; text-align: center; }
        .doc-module-nav i { display: none; }

        .doc-steps { margin: 10px 0 14px; }
        .doc-step { font-size: 12px; background: #fff6ea; border-radius: 4px; padding: 6px 10px; margin-bottom: 6px; }
        .doc-step-num { display: inline-block; width: 20px; height: 20px; line-height: 20px; text-align: center; border-radius: 50%; background: #ff9500; color: #fff; font-weight: bold; font-size: 11px; margin-right: 6px; }

        table.doc-catalogue { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.doc-catalogue th, table.doc-catalogue td { border: 1px solid #ccc; padding: 6px 10px; text-align: left; font-size: 11px; }
        table.doc-catalogue th { background: #dbeafe; font-weight: bold; }
        table.doc-catalogue i { display: none; }

        .doc-shot { margin: 14px 0; text-align: center; }
        .doc-shot img { max-width: 100%; border: 1px solid #ccc; border-radius: 6px; }
    </style>
</head>
<body>
    <h1>GUIDE D'UTILISATION ATELIKO</h1>
    <h2 class="subtitle">Les images et les flèches vous montrent quoi toucher, étape par étape</h2>

    @include('documentation.content')

</body>
</html>
