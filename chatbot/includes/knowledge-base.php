
<?php

/**
 * Role-Based Job Portal Chatbot Knowledge Base
 */


function chatbotMatchesKeyword($question, $keyword)
{
    $stopWords = [
        'how', 'can', 'i', 'do', 'does', 'the',
        'a', 'an', 'to', 'for', 'please', 'is',
        'my', 'me', 'could', 'would', 'like'
    ];

    $normalize = function ($text) use ($stopWords) {
        $text = strtolower($text);
        $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
        $words = preg_split('/\s+/', trim($text));

        $words = array_filter($words, function ($word) use ($stopWords) {
            return $word !== '' && !in_array($word, $stopWords, true);
        });

        return implode(' ', $words);
    };

    $normalizedQuestion = $normalize($question);
    $normalizedKeyword = $normalize($keyword);

    return $normalizedKeyword !== '' &&
        strpos($normalizedQuestion, $normalizedKeyword) !== false;
}

function getKnowledgeBaseResponse($question, $userRole = 'guest')
{
    // Normalize question
    $question = strtolower(trim($question));
    $question = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $question);
    $question = preg_replace('/\s+/', ' ', $question);


    // Thank you response
    if (preg_match('/\b(thank you|thanks|thankyou|thx)\b/', $question)) {
        return "You're very welcome! 😊 I am always happy to help. Feel free to ask me whenever you need assistance with our Job Portal.";
    }

    // Goodbye response
    if (preg_match('/\b(bye|goodbye|see you|see you later)\b/', $question)) {
        return "Goodbye! 👋 Thank you for using our Job Portal. Have a great day!";
    }

    // Assistant introduction
    if (
        preg_match('/\b(who are you|what are you|your name|introduce yourself)\b/', $question)
    ) {
        return "I am your AI Job Portal Assistant. 🤖 I can help you understand Job Portal features, find information about jobs, applications, resumes and interviews.";
    }

    // Help request
    if (preg_match('/\b(help|what can you do|how can you help)\b/', $question)) {
        if ($userRole === 'employer') {
            return "I can help you post and manage jobs, review applications, manage candidates and schedule interviews. Ask me any question about your recruitment activities!";
        }

        if ($userRole === 'seeker') {
            return "I can help you find jobs, apply for vacancies, upload your resume, check application status and understand interview information. What would you like to know?";
        }

        return "I can help you with registration, login, finding jobs, applying for jobs, resumes and interviews.";
    }


    // Greeting responses based on user role
    if (
        preg_match('/\b(hello|hi|hey|namaste|good morning|good evening)\b/', $question)
    ) {
        if ($userRole === 'employer') {
            return 'Hello, Employer! 👋 Welcome back. I am your Job Portal Assistant. I can help you post jobs, manage vacancies, review applications, shortlist candidates and schedule interviews. What would you like to know?';
        }

        if ($userRole === 'seeker') {
            return 'Hello, Job Seeker! 👋 Welcome back. I can help you find jobs, apply for vacancies, upload your resume, understand your application status and check interview information. How can I help you?';
        }

        return 'Hello! 👋 Welcome to our Job Portal. I can help you with registration, login, jobs, applications, resumes and interviews.';
    }

    // Common questions for all users
    $commonQuestions = [

        [
            'keywords' => ['register', 'registration', 'sign up', 'create account'],
            'answer' => 'To create an account, open the Registration page, enter the required information and choose your account type. You can register as a Job Seeker or Employer.'
        ],

        [
            'keywords' => ['login', 'log in', 'sign in', 'cannot login', 'forgot password'],
            'answer' => 'To log in, open the Login page and enter your registered email and password. Make sure you use the correct credentials for your account.'
        ],

        [
            'keywords' => ['about portal', 'what is this portal', 'what is job portal', 'purpose of portal'],
            'answer' => 'This Job Portal connects Job Seekers with Employers. Job Seekers can explore vacancies and apply for jobs, while Employers can publish vacancies and manage applications. The system also includes Machine Learning-based resume category classification.'
        ],

        [
            'keywords' => ['ai feature', 'machine learning', 'resume classification', 'resume prediction', 'ml feature'],
            'answer' => 'Our Job Portal includes a Machine Learning-based Resume Category Classification feature. It analyzes resume information and predicts a suitable job category to assist the recruitment process.'
        ],

        [
            'keywords' => ['contact support', 'contact admin', 'help support'],
            'answer' => 'If you need further assistance, please use the contact or support information provided on the Job Portal website.'
        ]
    ];

    // Employer-specific questions
    $employerQuestions = [

        [
            'keywords' => ['post a job', 'post job', 'add job', 'create job', 'publish job', 'job posting', 'new vacancy', 'post a new job vacancy', 'how can i post a job', 'create a job vacancy', 'add new job', 'post job vacancy', 'publish a job'],
            'answer' => 'To post a job, log in using your Employer account and open the Employer Dashboard. Go to the job management or Post Job section, enter the job title, description, requirements and other required details, then submit the form to publish the vacancy.'
        ],

        [
            'keywords' => ['manage jobs', 'my jobs', 'view jobs', 'edit job', 'update job', 'delete job', 'close job', 'manage my posted job vacancies','how can i manage posted jobs','manage posted jobs','manage job vacancies','edit or delete job','update job posting'],
            'answer' => 'You can manage your published vacancies from the Employer Dashboard. Open the job management section to view your jobs and use the available options to edit, update or manage them.'
        ],

        [
            'keywords' => ['view applications', 'received applications', 'applicants', 'who applied', 'job applicants', 'candidate applications'],
            'answer' => 'To review applications, open your Employer Dashboard and go to the applications section. Select a job to review the candidates who have applied and view the application information available to your account.'
        ],

        [
            'keywords' => ['shortlist candidate', 'select candidate', 'approve application', 'reject application', 'decline application', 'application decision'],
            'answer' => 'You can review applicants from the applications section of your Employer Dashboard. Check their available resume and application details, then use the status management options provided by the portal to make your recruitment decision.'
        ],

        [
            'keywords' => ['schedule interview', 'set interview', 'arrange interview', 'interview date', 'interview time', 'invite candidate'],
            'answer' => 'To schedule an interview, open the relevant application from your Employer Dashboard and use the interview scheduling option if available. Provide the interview date, time, type, location and any additional notes, then save the details.'
        ],

        [
            'keywords' => ['view interview', 'manage interview', 'upcoming interview', 'interview schedule'],
            'answer' => 'You can review interview information through the relevant application or interview management section of your Employer Dashboard.'
        ],

    [
    'keywords' => [
        'create employer account',
        'employer account registration',
        'register as employer',
        'sign up as employer'
      ],
    'answer' => 'To create an Employer account, visit the registration page of the Job Portal. Select the Employer account type and fill in the required details such as your company name, email address and password. Submit the registration form to create your account. After registration, log in using your Employer account to access the Employer Dashboard and manage recruitment activities.'
    ],

        [
            'keywords' => ['employer dashboard', 'employer panel', 'employer account'],
            'answer' => 'Your Employer Dashboard is the main area for managing job vacancies, reviewing applications and handling recruitment activities. Log in using your Employer account to access the available features.'
        ],

        [
            'keywords' => ['employer resume', 'candidate resume', 'applicant cv', 'view cv'],
            'answer' => 'You can review the resume or CV information submitted with applications from the relevant application section of your Employer Dashboard, where the portal provides access.'
        ]
    ];

    // Job Seeker-specific questions
    $seekerQuestions = [

        [
            'keywords' => ['find job', 'search job', 'available jobs', 'browse jobs', 'looking for job', 'job vacancy'],
            'answer' => 'To find jobs, log in as a Job Seeker and open the Jobs section. Browse available vacancies, search for suitable opportunities and open a job listing to read its requirements and description.'
        ],

    [
    'keywords' => [
        'create job seeker account',
        'register as job seeker',
        'job seeker registration',
        'sign up as job seeker',
        'how to register as job seeker'
      ],
    'answer' => 'To create a Job Seeker account, visit the registration page of the Job Portal. Select the Job Seeker account type and fill in the required details such as your name, email address and password. Submit the registration form to create your account. After registration, log in using your email address and password to explore job opportunities.'
    ],

    [
    'keywords' => [
        'rejected application',
        'application is rejected',
        'job application rejected',
        'why was my application rejected',
        'application declined',
        'my application was declined'
      ],
    'answer' => 'If your job application is rejected or marked as Declined, do not be discouraged. Review the job requirements and compare them with your skills and experience. Try to improve your resume, develop relevant skills and prepare better for future opportunities. You can continue exploring and applying for other suitable jobs through the Job Portal. If contact information is available, you may ask the Employer for feedback.'
    ],

    [
    'keywords' => [
        'multiple jobs',
        'apply for multiple jobs',
        'apply to multiple jobs',
        'several jobs at once',
        'more than one job',
        'multiple job applications'
      ],
    'answer' => 'Yes, you can apply for multiple suitable job opportunities through the Job Portal, provided you meet the requirements of each position. Review each job description carefully and submit a separate application with the required information and resume. Make sure your skills and qualifications match the jobs you choose.'
    ],

    [
    'keywords' => [
        'why is my application pending',
        'application still pending',
        'why application pending',
        'job application pending',
        'pending application status'
      ],
    'answer' => 'Your job application may still be Pending because the Employer has not yet updated its decision. Employers may need time to review your application and resume. You can check the latest status in the Applications section of your Job Seeker account. Please be patient and check again later. If contact information is available, you may also contact the Employer for an update.'
    ],

    [
    'keywords' => [
        'what happens after i submit',
        'after submitting application',
        'after i apply for job',
        'after job application',
        'application submission process'
      ],
    'answer' => 'After submitting your job application, your application is recorded in the Job Portal and becomes available to the Employer for review. The Employer may review your resume and application details and update your application status. You can log in to your Job Seeker account and check the Applications section to see the latest status. If you are selected, the Employer may schedule an interview and provide the interview details through the portal.'
    ],

        [
            'keywords' => ['application status', 'check status', 'my applications', 'track application', 'pending application', 'check status of my job application','how can i check application status','check application status','track job application','application status update','status of my application'],
            'answer' => 'To check your application status, log in as a Job Seeker and open the applications section of your account. You can review the status displayed for your submitted applications.'
        ],

        [
            'keywords' => ['apply for job', 'apply job', 'how to apply', 'submit application', 'job application'],
            'answer' => 'To apply for a job, log in as a Job Seeker, browse available vacancies and open the job details. Review the requirements, provide the requested information and CV, then submit your application using the Apply option.'
        ],

    [
    'keywords' => [
        'resume suitable for it job',
        'make resume suitable',
        'resume for it job',
        'it job resume',
        'it resume'
      ],
    'answer' => 'To make your resume suitable for an IT job, highlight your technical skills, programming languages, database knowledge, academic projects, internships and relevant certifications. Include technologies such as Python, Java, PHP, HTML, CSS, JavaScript or SQL if you have practical knowledge of them. Describe your projects and explain the technologies you used. Keep your resume clear, organized and relevant to the IT position you are applying for.'
    ],

    [
    'keywords' => [
        'skills should include',
        'what skills should i include',
        'skills in resume',
        'resume skills',
        'skills for resume'
      ],
    'answer' => 'The skills you include in your resume should match the job you are applying for. For IT jobs, you can mention programming languages, web development, database management, problem-solving, communication, teamwork and time management. Also include tools and technologies you have practical experience with. Only mention skills you genuinely know.'
    ],

        [
            'keywords' => ['improve resume', 'resume tips', 'good cv', 'make resume better'],
            'answer' => 'To improve your resume, include your contact information, education, technical skills, projects, certifications and relevant experience. Use clear headings and provide accurate information related to the jobs you want.'
        ],

        [
            'keywords' => ['upload resume', 'upload cv', 'add resume', 'submit resume', 'resume upload'],
            'answer' => 'You can provide your resume or CV while applying for a job. Follow the file upload instructions shown on the application page and make sure your resume contains accurate education, skills and experience information.'
        ],

        [
            'keywords' => ['approved application', 'declined application', 'rejected application', 'application result'],
            'answer' => 'You can check whether an application is Pending, Approved or Declined by visiting the applications section of your Job Seeker account. The status shown there reflects the latest information available in the portal.'
        ],

    [
    'keywords' => [
        'prepare for interview',
        'prepare interview',
        'interview preparation',
        'how to prepare for interview',
        'interview tips'
     ],
    'answer' => 'Congratulations on your interview! To prepare, research the company and the job role, review the skills mentioned in the job description, practice common interview questions, prepare examples of your projects and experience, and keep your resume ready. Be punctual, dress professionally and communicate confidently. Good luck!'
    ],

        [
            'keywords' => ['interview details', 'interview schedule', 'my interview', 'interview date', 'interview time', 'interview invitation'],
            'answer' => 'If an Employer schedules an interview for your application, log in to your Job Seeker account and check the relevant application or interview information for the date, time, type and location.'
        ],

        [
            'keywords' => ['job seeker dashboard', 'seeker dashboard', 'my dashboard'],
            'answer' => 'Your Job Seeker Dashboard helps you access job opportunities, submitted applications and other available account features. Log in using your Job Seeker account to continue.'
        ],

        [
            'keywords' => ['resume category', 'predicted category', 'job category prediction', 'resume analysis', 'ai classify my resume','how does ai classify resume','ai resume classification','resume job category','classify resume into job categories','how resume classification works'],
            'answer' => 'Our Job Portal uses Machine Learning to analyze the text and information in your uploaded resume and predict the most suitable job category. The system displays the predicted category along with a confidence score to indicate how confident the model is in its prediction. You can review the predicted category and confirm the appropriate category if the portal provides that option.'
        ]

    ];

    // Select questions according to logged-in user's role
    if ($userRole === 'employer') {
        $roleQuestions = $employerQuestions;
    } elseif ($userRole === 'seeker') {
        $roleQuestions = $seekerQuestions;
    } else {
        $roleQuestions = [];
    }

    // Check role-specific questions first
    foreach ($roleQuestions as $item) {
        foreach ($item['keywords'] as $keyword) {
            if (chatbotMatchesKeyword($question, $keyword)) {
                return $item['answer'];
            }
        }
    }

    // Check common questions
    foreach ($commonQuestions as $item) {
        foreach ($item['keywords'] as $keyword) {
            if (chatbotMatchesKeyword($question, $keyword)) {
                return $item['answer'];
            }
        }
    }

    // Role-specific fallback responses
    if ($userRole === 'employer') {
        return 'I am your Employer Assistant. I can help you with posting jobs, managing vacancies, reviewing applicants, candidate selection and interview scheduling. Could you please ask your question in another way?';
    }

    if ($userRole === 'seeker') {
        return 'I am your Job Seeker Assistant. I can help you with finding jobs, applying for vacancies, uploading resumes, checking application status and interview information. Could you please ask your question in another way?';
    }

    return 'Sorry, I could not find a reliable answer to your question. You can ask me about registration, login, finding jobs, applying for jobs, resumes, employers or interviews.';
}
