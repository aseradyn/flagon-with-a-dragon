<?php
    header("Content-Type: application/rss+xml; charset=UTF-8");
    include_once $_SERVER["DOCUMENT_ROOT"]."/utilities/fetchEphemera.php";
    include_once $_SERVER["DOCUMENT_ROOT"]."/utilities/processMarkdown.php";

    $siteRoot = "https://www.jmenning.com";
    $list = fetchEphemera(20);
    $date = date(DATE_RFC2822);

    // Turn a post's HTML into something feed readers can display
    function feedHtml(string $html, string $siteRoot) {
        // feed readers don't know the site's <photo-gallery> element
        // (it can also appear as raw HTML with attributes, like makeThumbnail="true")
        $html = preg_replace('/<photo-gallery\b[^>]*>/', '<p>', $html);
        $html = str_replace('</photo-gallery>', '</p>', $html);

        // site-relative links and images ("/photos/...") need the full domain
        $html = preg_replace('/(\s(?:src|href)=")\/(?!\/)/', '$1'.$siteRoot.'/', $html);

        return $html;
    }

    echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
?>
<rss xmlns:atom="http://www.w3.org/2005/Atom" version="2.0">
    <channel>
        <title>Jill Menning: Ephemera</title>
        <link><?= $siteRoot ?></link>
        <description>The latest ephemera</description>
        <language>en-us</language>
        <pubDate><?= $date ?></pubDate>
        <atom:link href="<?= $siteRoot ?>/ephemera/rss.php" rel="self" type="application/rss+xml"/>

        <?php

            foreach($list as $post) {
                $Parsedown = new SiteParsedown();
                $markdown = file_get_contents($post);
                $content = feedHtml($Parsedown->text($markdown), $siteRoot);

                // Escape only XML's own special characters. htmlentities() would turn
                // characters like – or the emoji zero-width joiner into HTML entities
                // (&ndash;, &zwj;) that XML doesn't know, which breaks the whole feed.
                $encodedContent = htmlspecialchars($content, ENT_QUOTES | ENT_XML1, 'UTF-8');

                $dateStartPosition = strpos($post, "ephemera/") + 9;
                $postDate = substr($post, $dateStartPosition, 10);
                $dateYear = substr($postDate, 0, 4);
                $dateMonth = substr($postDate, 5, 2);
                $dateDay = substr($postDate, 8, 2);
                $publishDate = date(DATE_RFC2822, mktime(0,0,0,$dateMonth, $dateDay, $dateYear));

                $fileName = substr($post, $dateStartPosition);
                $clippedFileName = substr($fileName, 0, -3);
                $url = "$siteRoot/ephemera/$clippedFileName";

                echo "
                    <item>
                        <pubDate>$publishDate</pubDate>
                        <description>$encodedContent</description>
                        <link>$url</link>
                        <guid>$url</guid>
                    </item>
                ";
            }

        ?>

    </channel>
</rss>
