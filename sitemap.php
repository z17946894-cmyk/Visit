<?php

include "config/koneksi.php";

header(
"Content-Type: text/xml"
);

echo '<?xml version="1.0" encoding="UTF-8"?>';

?>

<urlset
xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">

<url>

<loc>

http://localhost/visit/

</loc>

</url>

<?php

$news = mysqli_query($conn,"
SELECT *
FROM news
");

while($row=mysqli_fetch_array($news))
{
?>

<url>

<loc>

http://localhost/visit/discover/news_detail.php?slug=<?php echo $row['slug']; ?>

</loc>

</url>

<?php
}
?>

</urlset>