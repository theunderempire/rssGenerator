<?php

class HeadlineGetter
{
    private $headlineFileLocation = '/var/www/html/theunderempire.com/public_html/rssgenerator/headlines.txt';
    private $feedFileLocation = '../feedfile.txt';
    private $headlineText = '';
    private $curSrc = '';
    private $totalLen = 0;
    private $headlineCount = 0;

    // Grabs all RSS source URLs from feedfile.txt and loads them into an array
    private function readSourceList()
    {
        $srcs = array();
        $feedFile = fopen($this->feedFileLocation, 'r') or die("Unable to open file!");
        while(!feof($feedFile)) {
            $line = (string) trim(fgets($feedFile));
            if($line) array_push($srcs, $line);
        }
        fclose($feedFile);
        return $srcs;
    }

    // Returns a DomDocument with the source XML loaded
    private function getXML($src)
    {
        return DOMDocument::load($src);
    }

    // Prints the <title>s of the XML items passed in
    private function printTitles($items, $titleLimit = 5)
    {
        $fp = fopen($this->headlineFileLocation, 'a') or die('Could not open file');

        for ($i=0; $i<$titleLimit; $i++) {
            if($items->item($i)) {
                $itemTitle=$items->item($i)->getElementsByTagName('title')->item(0)->childNodes->item(0)->nodeValue;
                $this->headlineCount++;
                $this->totalLen += strlen($itemTitle);
                fwrite($fp, $itemTitle . "\n");
            }
        }
        fclose($fp);
    }

    public function getAvgHeadlineLength()
    {
        //echo (string)$this->totalLen . 'totalLen<br>';
        return ceil($this->totalLen / $this->headlineCount);
    }

    public function getHeadlineText()
    {
        return $this->headlineText;
    }

    private function sanitizeHeadlines()
    {
        $this->headlineText = strtolower($this->headlineText);
        $sanitize = [
            '’',
            '!',
            '\'',
            '"',
            '”',
            '“',
            '–',
            '‘',
            '|',
        ];
        $this->headlineText = str_replace($sanitize, '', $this->headlineText);
    }

    private function readTitles() {
        // Read from file
        $fp = fopen($this->headlineFileLocation, 'r') or die('Could not open file');
        while(! feof($fp))
        {
            $string = fgets($fp) . "<br>";
            $this->headlineText = $this->headlineText . $string;
        }
        fclose($fp);

        // Sanitize the headline
        $this->sanitizeHeadlines();

        // TODO: REMOVE THIS
        //echo $this->headlineText;
    }

    private function writeHeadlinesToFile()
    {
            $srcList = $this->readSourceList();
            for($srcCount = 0; $srcCount < count($srcList); $srcCount++) {
                $xmlDoc = $this->getXML($srcList[$srcCount]);
                if($xmlDoc) {
                    $this->curSrc = $srcList[$srcCount];
                    $items=$xmlDoc->getElementsByTagName('item');
                    $this->printTitles($items);
                } else {
                    echo 'failed to retrieve data from ' . $this->curSrc . '<br>';
                }
            }
            echo 'completed';
    }

    private function clearHeadlinesFile()
    {
        $fp = fopen($this->headlineFileLocation, 'w') or die('Could not open file');
        fclose($fp);
    }

    public function __construct($source)
    {
        // If source, need to pull in article and write them to file
        if($source) {
            $this->clearHeadlinesFile();
            $this->writeHeadlinesToFile();
        } else {
            $this->readTitles();
        }
    }
}

$source = $_GET['source'];

if($source) {
    $headlineGetter = new HeadlineGetter($source);
}
