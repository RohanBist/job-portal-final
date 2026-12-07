<?php

class ResumeClassifier
{
    /**
     * Sends a resume to the Flask ML service
     * and returns the classification result.
     *
     * @param string $filePath   Actual file path on disk
     * @param string $storedName Stored filename (must keep .pdf or .docx extension)
     *
     * @return array|null  null on ANY failure (the application must never be blocked)
     */
    public static function predict($filePath, $storedName)
    {
        try {

            // 1. Check whether the file exists and is readable
            if (!is_file($filePath) || !is_readable($filePath)) {
                error_log('ResumeClassifier: file not found or unreadable: ' . $filePath);
                return null;
            }

            // 2. Get Flask configuration (with safe fallbacks)
            $url = rtrim(Config::get('ml/url') ?: 'http://127.0.0.1:5000', '/');
            $connectTimeout = (int) (Config::get('ml/connect_timeout') ?: 2);
            $timeout = (int) (Config::get('ml/timeout') ?: 10);

            // 3. Validate the extension (Flask picks the text extractor from it)
            $extension = strtolower(pathinfo($storedName, PATHINFO_EXTENSION));

            if (!in_array($extension, ['pdf', 'docx'], true)) {
                error_log('ResumeClassifier: unsupported extension: ' . $extension);
                return null;
            }

            // 4. Determine MIME type (fall back if the fileinfo extension is off)
            $mimeType = function_exists('mime_content_type')
                ? mime_content_type($filePath)
                : false;

            if (!$mimeType) {
                $mimeType = ($extension === 'pdf')
                    ? 'application/pdf'
                    : 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            }

            // 5. Create CURLFile (keep the extension in the filename)
            $cfile = new CURLFile(
                $filePath,
                $mimeType,
                basename($storedName)
            );

            // 6. Initialize cURL
            $ch = curl_init($url . '/predict');

            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => ['resume' => $cfile],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => $connectTimeout,
                CURLOPT_TIMEOUT        => $timeout,
            ]);

            // 7. Execute request
            $response = curl_exec($ch);

            if ($response === false) {
                error_log('ResumeClassifier cURL error: ' . curl_error($ch));
                curl_close($ch);
                return null;
            }

            $httpStatus = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // 8. Check HTTP status
            if ($httpStatus !== 200) {
                error_log("ResumeClassifier HTTP $httpStatus: $response");
                return null;
            }

            // 9. Decode JSON response
            $data = json_decode($response, true);

            if (!is_array($data)) {
                error_log('ResumeClassifier: response was not valid JSON');
                return null;
            }

            // 10. Validate required response fields
            if (
                !isset($data['category']) ||
                !isset($data['confidence']) ||
                !is_string($data['category']) ||
                !is_numeric($data['confidence'])
            ) {
                error_log('ResumeClassifier: response missing category or confidence');
                return null;
            }

            // 11. Return prediction information
            $top = [];
            if (isset($data['top_predictions']) && is_array($data['top_predictions'])) {
                foreach (array_slice($data['top_predictions'], 0, 3) as $item) {
                    if (
                        is_array($item) &&
                        isset($item['category'], $item['confidence']) &&
                        is_string($item['category']) &&
                        is_numeric($item['confidence'])
                    ) {
                        $top[] = [
                            'category'   => $item['category'],
                            'confidence' => (float) $item['confidence'],
                        ];
                    }
                }
            }

            $level = $data['match_level'] ?? 'Low';
            if (!in_array($level, ['High', 'Medium', 'Low'], true)) {
                $level = 'Low';   // unknown value = treat as the most cautious level
            }

            return [
                'category'        => $data['category'],
                'confidence'      => (float) $data['confidence'],   // 0 to 1 (raw model score)
                'match_level'     => $level,
                'margin'          => isset($data['margin']) ? (float) $data['margin'] : null,
                'top_predictions' => $top,
                'model_name'      => (string) ($data['model_name'] ?? 'Unknown'),
                'inference_ms'    => $data['inference_ms'] ?? null,
            ];

        } catch (Throwable $e) {

            // Log the error without exposing it to the user
            error_log('ResumeClassifier failed: ' . $e->getMessage());

            return null;
        }
    }
}