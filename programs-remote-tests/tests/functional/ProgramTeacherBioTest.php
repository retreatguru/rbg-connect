<?php

class ProgramTeacherBioTest extends \Codeception\Test\Unit
{
    public function testBioKeepsItsLinks()
    {
        $html = $this->renderProgramWithBio(
            '<p><strong>Author</strong> of <em><a class="Hyperlink" href="https://example.com/book" rel="noopener" target="_blank"><span>Moving Poetics</span></a></em>, a book. Write to <a href="mailto:yogi@example.com">Yogi</a>.</p>'
        );

        $this->assertStringContainsString(
            'Author of <a href="https://example.com/book" rel="noopener" target="_blank">Moving Poetics</a>, a book. Write to <a href="mailto:yogi@example.com">Yogi</a>.',
            $html
        );
    }

    public function testWordLimitStillApplies()
    {
        $words = implode(' ', array_fill(0, 99, 'word'));

        $this->assertStringContainsString(
            $words.' <a href="https://example.com/cut">first&hellip;</a>',
            $this->renderProgramWithBio('<p>'.$words.' <a href="https://example.com/cut">first second</a> hidden</p>'),
            'A link cut by the limit is closed'
        );
        $this->assertStringContainsString(
            $words.' last&hellip;',
            $this->renderProgramWithBio('<p>'.$words.' last <a href="https://example.com/hidden">hidden</a></p>'),
            'A link past the limit is left out'
        );
    }

    public function testBioStopsAt200WordsUnderAHigherLimit()
    {
        $options = new ReflectionProperty('RS_Connect', 'options');
        $original_options = $options->getValue($GLOBALS['RS_Connect']);
        $options->setValue($GLOBALS['RS_Connect'], array('rs_template' => array('limit_description' => 300)));

        $html = $this->renderProgramWithBio('<p><a href="https://example.com/a">first</a>'.str_repeat(' word', 250).'</p>');

        $options->setValue($GLOBALS['RS_Connect'], $original_options);
        $this->assertStringContainsString('<a href="https://example.com/a">first</a>', $html);
        $this->assertSame(199, substr_count($html, ' word'));
    }

    public function testOddLinksDoNotLeakIntoTheBio()
    {
        $html = $this->renderProgramWithBio(
            '<p>One <a href="https://example.com/photo"><img src="photo.jpg"></a> two <a href="javascript:alert(1)" onclick="alert(1)">three</a>. <a name="top">Bookmark</a> <A HREF="https://example.com/old">old</A></p>'
        );

        $this->assertStringNotContainsString('https://example.com/photo', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringContainsString('three</a>. Bookmark <', $html);
        $this->assertStringContainsString('"https://example.com/old">old</a>', $html);
    }

    private function renderProgramWithBio($bio)
    {
        $GLOBALS['shortcode_atts'] = array();
        $GLOBALS['rs_the_program'] = (object) array(
            'ID' => 33,
            'title' => 'Program with a teacher',
            'teacher_details' => (object) array(
                'teacher_settings' => (object) array('title' => 'Leader', 'title_plural' => 'Leaders'),
                'teacher_objects' => array((object) array(
                    'ID' => 2,
                    'slug' => 'yogi-bear',
                    'name' => 'Yogi Bear',
                    'text' => wp_trim_words($bio, 200),
                    'post_content' => $bio,
                )),
            ),
        );

        ob_start();
        include dirname(__DIR__, 3).'/programs-remote-listings/templates/shortcode-programs-single.php';

        return ob_get_clean();
    }
}
