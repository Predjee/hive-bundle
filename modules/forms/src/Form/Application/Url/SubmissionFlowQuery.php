<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Application\Url;

/**
 * @api
 */
final class SubmissionFlowQuery
{
    public const string RETURN_TO = 'return_to';

    public const string SUBMISSION = 'hive_submission';

    public const string FORM_ID = 'hive_form_id';

    public const string SIGNATURE = 'hive_sig';

    /**
     * On the way back to the page of the site, so that a browser asks for it again.
     */
    public const string SENT = 'hive_sent';

    /**
     * Named by Symfony's UriSigner.
     */
    public const string EXPIRATION = '_expiration';

    public const array RESERVED = [self::RETURN_TO, self::SUBMISSION, self::FORM_ID, self::SIGNATURE, self::EXPIRATION, self::SENT, 'id'];

    private function __construct()
    {
    }
}
