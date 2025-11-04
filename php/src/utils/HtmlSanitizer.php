<?php

/**
 * HTML Sanitizer Utility
 * Uses HTMLPurifier to clean and sanitize rich text content
 */
class HtmlSanitizer
{
    private static $purifier = null;

    /**
     * Get configured HTMLPurifier instance
     */
    private static function getPurifier()
    {
        if (self::$purifier === null) {
            // Load HTMLPurifier manually (no Composer)
            require_once __DIR__ . '/../../lib/htmlpurifier/library/HTMLPurifier.auto.php';
            
            // Completely suppress all warnings and notices during HTMLPurifier setup
            $originalErrorHandler = set_error_handler(function() { return true; });
            
            try {
                $config = HTMLPurifier_Config::createDefault();
                
                // Allow safe HTML tags for rich text (no images)
                $config->set('HTML.Allowed', 'p,br,strong,b,em,i,u,ul,ol,li,h1,h2,h3,h4,h5,h6,a[href],blockquote,code,pre');
                
                // Allow safe attributes
                $config->set('HTML.AllowedAttributes', 'a.href');
                
                // Set allowed schemes for links
                $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
                
                // Auto-paragraph conversion
                $config->set('AutoFormat.AutoParagraph', true);
                
                // Remove empty paragraphs
                $config->set('AutoFormat.RemoveEmpty', true);
                
                // Disable cache to avoid permission and configuration issues
                $config->set('Cache.DefinitionImpl', null);
                
                self::$purifier = new HTMLPurifier($config);
            } finally {
                // Restore original error handler
                if ($originalErrorHandler !== null) {
                    set_error_handler($originalErrorHandler);
                } else {
                    restore_error_handler();
                }
            }
        }
        
        return self::$purifier;
    }

    /**
     * Sanitize HTML content
     * 
     * @param string $html Raw HTML content
     * @return string Sanitized HTML
     */
    public static function sanitize($html)
    {
        if (empty($html)) {
            return '';
        }
        
        $purifier = self::getPurifier();
        
        // Suppress warnings during purification as well
        $originalErrorHandler = set_error_handler(function() { return true; });
        try {
            $result = $purifier->purify($html);
        } finally {
            if ($originalErrorHandler !== null) {
                set_error_handler($originalErrorHandler);
            } else {
                restore_error_handler();
            }
        }
        
        return $result;
    }

    /**
     * Sanitize and prepare for database storage
     * 
     * @param string $html Raw HTML content
     * @return string Sanitized HTML ready for storage
     */
    public static function sanitizeForStorage($html)
    {
        return self::sanitize($html);
    }

    /**
     * Sanitize and prepare for display
     * Handles both HTML content and plain text
     * 
     * @param string $html Stored HTML content or plain text
     * @return string Sanitized HTML ready for display
     */
    public static function sanitizeForDisplay($html)
    {
        if (empty($html)) {
            return '';
        }
        
        // Check if content contains HTML tags
        if ($html !== strip_tags($html)) {
            // Content has HTML tags, sanitize it
            return self::sanitize($html);
        } else {
            // Plain text, convert to HTML with line breaks
            return self::textToHtml($html);
        }
    }

    /**
     * Convert plain text to HTML
     * 
     * @param string $text Plain text
     * @return string HTML with proper line breaks
     */
    public static function textToHtml($text)
    {
        if (empty($text)) {
            return '';
        }
        
        // Convert line breaks to <br> tags
        $html = nl2br(htmlspecialchars($text));
        return $html;
    }

    /**
     * Strip all HTML tags and return plain text
     * 
     * @param string $html HTML content
     * @return string Plain text
     */
    public static function stripTags($html)
    {
        return strip_tags($html);
    }

    /**
     * Get excerpt from HTML content
     * 
     * @param string $html HTML content
     * @param int $length Maximum length
     * @return string Excerpt
     */
    public static function excerpt($html, $length = 150)
    {
        $text = self::stripTags($html);
        
        if (mb_strlen($text) <= $length) {
            return $text;
        }
        
        return mb_substr($text, 0, $length) . '...';
    }
}
