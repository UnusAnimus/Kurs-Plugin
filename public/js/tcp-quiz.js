/**
 * Theme Course Pro - Quiz Engine JavaScript
 * 
 * Handles quiz interactions, AJAX requests, and UI updates
 * 
 * @package Theme_Course_Pro
 * @since 1.0.0
 */

(function($) {
    'use strict';

    // Quiz State
    const QuizState = {
        quizId: 0,
        attemptId: 0,
        questions: [],
        currentIndex: 0,
        answers: {},
        timeLimit: 0,
        timerInterval: null,
        remainingTime: 0
    };

    /**
     * Initialize Quiz
     */
    function initQuiz() {
        // Start Quiz Button
        $(document).on('click', '.tcp-start-quiz', function(e) {
            e.preventDefault();
            const $container = $(this).closest('.tcp-quiz-container');
            startQuiz($container);
        });

        // Resume Quiz Button
        $(document).on('click', '.tcp-resume-quiz', function(e) {
            e.preventDefault();
            const $container = $(this).closest('.tcp-quiz-container');
            const attemptId = $(this).data('attempt-id');
            resumeQuiz($container, attemptId);
        });

        // Option Selection
        $(document).on('click', '.tcp-option-item', function() {
            selectOption($(this));
        });

        // Navigation
        $(document).on('click', '.tcp-prev-question', function() {
            navigateQuestion(-1);
        });

        $(document).on('click', '.tcp-next-question', function() {
            navigateQuestion(1);
        });

        // Finish Quiz
        $(document).on('click', '.tcp-finish-quiz', function() {
            finishQuiz();
        });

        // Retry Quiz
        $(document).on('click', '.tcp-retry-quiz', function() {
            const $container = $(this).closest('.tcp-quiz-container');
            retryQuiz($container);
        });

        // Matching: Drag & Drop Events
        initMatchingDragDrop();
        
        // Ordering: Sortable Events
        initOrderingDragDrop();
        
        // Matching: Remove matched item
        $(document).on('click', '.tcp-matching-remove', function(e) {
            e.stopPropagation();
            const $matched = $(this).closest('.tcp-matching-matched-item');
            const $dropZone = $matched.closest('.tcp-matching-drop-zone');
            const leftIndex = $dropZone.data('left-index');
            const rightIndex = $matched.data('right-index');
            const questionId = $dropZone.closest('.tcp-quiz-question').data('question-id');
            const question = QuizState.questions[QuizState.currentIndex];
            
            // Entferne aus Antworten
            if (QuizState.answers[questionId]) {
                delete QuizState.answers[questionId][leftIndex];
            }
            
            // Stelle drag item wieder her
            const rightText = question.right_items[rightIndex];
            const $rightColumn = $dropZone.closest('.tcp-matching-columns').find('.tcp-matching-right');
            $rightColumn.append('<div class="tcp-matching-drag-item" draggable="true" data-right-index="' + rightIndex + '">' + escapeHtml(rightText) + '</div>');
            
            // Leere Drop-Zone
            $dropZone.removeClass('has-match').html('<span class="tcp-drop-placeholder">Hier ablegen...</span>');
            
            // Speichere Antwort
            saveAnswer(questionId, QuizState.answers[questionId] || {});
        });
    }

    /**
     * Initialize Matching Drag & Drop
     */
    function initMatchingDragDrop() {
        let draggedItem = null;
        
        // Drag Start
        $(document).on('dragstart', '.tcp-matching-drag-item', function(e) {
            draggedItem = this;
            $(this).addClass('dragging');
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            e.originalEvent.dataTransfer.setData('text/plain', $(this).data('right-index'));
        });
        
        // Drag End
        $(document).on('dragend', '.tcp-matching-drag-item', function() {
            $(this).removeClass('dragging');
            draggedItem = null;
            $('.tcp-matching-drop-zone').removeClass('drag-over');
        });
        
        // Drag Over
        $(document).on('dragover', '.tcp-matching-drop-zone', function(e) {
            e.preventDefault();
            e.originalEvent.dataTransfer.dropEffect = 'move';
            $(this).addClass('drag-over');
        });
        
        // Drag Leave
        $(document).on('dragleave', '.tcp-matching-drop-zone', function() {
            $(this).removeClass('drag-over');
        });
        
        // Drop
        $(document).on('drop', '.tcp-matching-drop-zone', function(e) {
            e.preventDefault();
            $(this).removeClass('drag-over');
            
            if (!draggedItem) return;
            
            const $dropZone = $(this);
            const leftIndex = $dropZone.data('left-index');
            const rightIndex = $(draggedItem).data('right-index');
            const rightText = $(draggedItem).text();
            const questionId = $dropZone.closest('.tcp-quiz-question').data('question-id');
            
            // Falls bereits ein Item hier ist, zurück verschieben
            if ($dropZone.hasClass('has-match')) {
                const $existingMatched = $dropZone.find('.tcp-matching-matched-item');
                const existingRightIndex = $existingMatched.data('right-index');
                const existingText = QuizState.questions[QuizState.currentIndex].right_items[existingRightIndex];
                const $rightColumn = $dropZone.closest('.tcp-matching-columns').find('.tcp-matching-right');
                $rightColumn.append('<div class="tcp-matching-drag-item" draggable="true" data-right-index="' + existingRightIndex + '">' + escapeHtml(existingText) + '</div>');
            }
            
            // Item in Drop-Zone platzieren
            $dropZone.addClass('has-match').html(
                '<div class="tcp-matching-matched-item" data-right-index="' + rightIndex + '">' + 
                escapeHtml(rightText) + 
                ' <button type="button" class="tcp-matching-remove">&times;</button></div>'
            );
            
            // Originales Drag-Item entfernen
            $(draggedItem).remove();
            
            // Antwort speichern
            if (!QuizState.answers[questionId]) {
                QuizState.answers[questionId] = {};
            }
            QuizState.answers[questionId][leftIndex] = rightIndex;
            
            saveAnswer(questionId, QuizState.answers[questionId]);
        });
    }

    /**
     * Initialize Ordering Drag & Drop
     */
    function initOrderingDragDrop() {
        let draggedOrderItem = null;
        let dragOverItem = null;
        
        // Drag Start
        $(document).on('dragstart', '.tcp-ordering-item', function(e) {
            draggedOrderItem = this;
            $(this).addClass('dragging');
            e.originalEvent.dataTransfer.effectAllowed = 'move';
            e.originalEvent.dataTransfer.setData('text/plain', '');
            
            // Kleiner Timeout für besseren visuellen Effekt
            setTimeout(() => $(this).css('opacity', '0.4'), 0);
        });
        
        // Drag End
        $(document).on('dragend', '.tcp-ordering-item', function() {
            $(this).removeClass('dragging').css('opacity', '1');
            draggedOrderItem = null;
            dragOverItem = null;
            $('.tcp-ordering-item').removeClass('drag-over-top drag-over-bottom');
        });
        
        // Drag Over
        $(document).on('dragover', '.tcp-ordering-item', function(e) {
            e.preventDefault();
            if (this === draggedOrderItem) return;
            
            const $this = $(this);
            const rect = this.getBoundingClientRect();
            const midY = rect.top + rect.height / 2;
            
            // Entferne alle drag-over Klassen
            $('.tcp-ordering-item').removeClass('drag-over-top drag-over-bottom');
            
            // Bestimme ob oben oder unten
            if (e.originalEvent.clientY < midY) {
                $this.addClass('drag-over-top');
            } else {
                $this.addClass('drag-over-bottom');
            }
            
            dragOverItem = this;
        });
        
        // Drop
        $(document).on('drop', '.tcp-ordering-list', function(e) {
            e.preventDefault();
            
            if (!draggedOrderItem || !dragOverItem || draggedOrderItem === dragOverItem) return;
            
            const $list = $(this);
            const $dragged = $(draggedOrderItem);
            const $target = $(dragOverItem);
            
            // Füge vor oder nach dem Ziel ein
            if ($target.hasClass('drag-over-top')) {
                $dragged.insertBefore($target);
            } else {
                $dragged.insertAfter($target);
            }
            
            // Klassen entfernen
            $('.tcp-ordering-item').removeClass('drag-over-top drag-over-bottom dragging');
            
            // Nummerierung aktualisieren
            $list.find('.tcp-ordering-item').each(function(idx) {
                $(this).find('.tcp-ordering-number').text((idx + 1) + '.');
            });
            
            // Antwort speichern
            const questionId = $list.closest('.tcp-quiz-question').data('question-id');
            const newOrder = [];
            $list.find('.tcp-ordering-item').each(function() {
                newOrder.push($(this).data('original-index'));
            });
            
            QuizState.answers[questionId] = newOrder;
            saveAnswer(questionId, newOrder);
        });
        
        // Auch Drop auf List-Container erlauben
        $(document).on('dragover', '.tcp-ordering-list', function(e) {
            e.preventDefault();
        });
    }

    /**
     * Start Quiz
     */
    function startQuiz($container) {
        const quizId = $container.data('quiz-id');
        
        // Show loading
        $container.find('.tcp-quiz-start').html('<div class="tcp-quiz-loading"><span class="dashicons dashicons-update spin"></span> Wird geladen...</div>');

        $.ajax({
            url: tcp_quiz.ajax_url,
            type: 'POST',
            data: {
                action: 'tcp_start_quiz',
                nonce: tcp_quiz.nonce,
                quiz_id: quizId
            },
            success: function(response) {
                if (response.success) {
                    QuizState.quizId = quizId;
                    QuizState.attemptId = response.data.attempt_id;
                    QuizState.questions = response.data.questions;
                    QuizState.timeLimit = response.data.time_limit || 0;
                    QuizState.currentIndex = 0;
                    QuizState.answers = {};

                    // Hide start, show quiz content
                    $container.find('.tcp-quiz-start').hide();
                    $container.find('.tcp-quiz-resume').hide();
                    $container.find('.tcp-quiz-content').show();

                    // Start timer if needed
                    if (QuizState.timeLimit > 0) {
                        startTimer($container, QuizState.timeLimit * 60);
                    }

                    // Show first question
                    showQuestion($container, 0);
                } else {
                    showError($container, response.data.message || 'Fehler beim Starten des Quiz.');
                }
            },
            error: function() {
                showError($container, 'Verbindungsfehler. Bitte versuche es erneut.');
            }
        });
    }

    /**
     * Resume Quiz
     */
    function resumeQuiz($container, attemptId) {
        const quizId = $container.data('quiz-id');
        
        $container.find('.tcp-quiz-resume').html('<div class="tcp-quiz-loading"><span class="dashicons dashicons-update spin"></span> Wird geladen...</div>');

        $.ajax({
            url: tcp_quiz.ajax_url,
            type: 'POST',
            data: {
                action: 'tcp_resume_quiz',
                nonce: tcp_quiz.nonce,
                quiz_id: quizId,
                attempt_id: attemptId
            },
            success: function(response) {
                if (response.success) {
                    QuizState.quizId = quizId;
                    QuizState.attemptId = attemptId;
                    QuizState.questions = response.data.questions;
                    QuizState.timeLimit = response.data.time_limit || 0;
                    QuizState.currentIndex = response.data.current_index || 0;
                    QuizState.answers = response.data.answers || {};

                    $container.find('.tcp-quiz-start').hide();
                    $container.find('.tcp-quiz-resume').hide();
                    $container.find('.tcp-quiz-content').show();

                    if (response.data.remaining_time > 0) {
                        startTimer($container, response.data.remaining_time);
                    }

                    showQuestion($container, QuizState.currentIndex);
                } else {
                    showError($container, response.data.message);
                }
            },
            error: function() {
                showError($container, 'Verbindungsfehler.');
            }
        });
    }

    /**
     * Show Question
     */
    function showQuestion($container, index) {
        if (!$container) {
            $container = $('.tcp-quiz-container[data-quiz-id="' + QuizState.quizId + '"]');
        }

        const question = QuizState.questions[index];
        if (!question) {
            console.error('TCP Quiz: No question at index', index, 'Questions:', QuizState.questions);
            return;
        }

        QuizState.currentIndex = index;
        const totalQuestions = QuizState.questions.length;

        // Update progress
        const progressPercent = ((index + 1) / totalQuestions) * 100;
        $container.find('.tcp-quiz-progress-fill').css('width', progressPercent + '%');
        $container.find('.tcp-quiz-progress-text').text((index + 1) + ' / ' + totalQuestions);

        // Frage-Text - unterstütze beide Varianten: question und text
        const questionText = question.question || question.text || 'Frage ohne Text';

        // Build question HTML
        let html = '<div class="tcp-quiz-question" data-question-id="' + question.id + '">';
        html += '<div class="tcp-question-number">Frage ' + (index + 1) + ' von ' + totalQuestions + '</div>';
        html += '<div class="tcp-question-text">' + escapeHtml(questionText) + '</div>';

        // Options based on question type
        if (question.type === 'multiple_choice' || question.type === 'single_choice') {
            // Hinweis für Mehrfachauswahl
            const isMultiSelect = question.allow_multiple === true;
            if (isMultiSelect) {
                html += '<div class="tcp-question-hint-select"><span class="dashicons dashicons-info-outline"></span> Mehrere Antworten möglich (' + question.correct_count + ' richtige)</div>';
            }
            
            const selectTypeClass = isMultiSelect ? ' multi-select' : ' single-select';
            html += '<div class="tcp-question-options">';
            question.options.forEach(function(option, visualIndex) {
                // Verwende original_index für Backend-Auswertung (bei Randomisierung wichtig!)
                const optionIndex = option.original_index !== undefined ? option.original_index : visualIndex;
                const isSelected = QuizState.answers[question.id] === optionIndex || 
                                  (Array.isArray(QuizState.answers[question.id]) && QuizState.answers[question.id].includes(optionIndex));
                const selectedClass = isSelected ? ' selected' : '';
                const optionText = option.text || option;
                html += '<div class="tcp-option-item' + selectTypeClass + selectedClass + '" data-option-index="' + optionIndex + '">';
                html += '<span class="tcp-option-marker">' + String.fromCharCode(65 + visualIndex) + '</span>';
                html += '<span class="tcp-option-text">' + escapeHtml(optionText) + '</span>';
                html += '</div>';
            });
            html += '</div>';
        } else if (question.type === 'true_false') {
            html += '<div class="tcp-question-options">';
            ['Wahr', 'Falsch'].forEach(function(option, optIndex) {
                const isSelected = QuizState.answers[question.id] === optIndex;
                const selectedClass = isSelected ? ' selected' : '';
                html += '<div class="tcp-option-item single-select' + selectedClass + '" data-option-index="' + optIndex + '">';
                html += '<span class="tcp-option-marker">' + (optIndex === 0 ? '✓' : '✗') + '</span>';
                html += '<span class="tcp-option-text">' + option + '</span>';
                html += '</div>';
            });
            html += '</div>';
        } else if (question.type === 'text' || question.type === 'short_answer') {
            const currentAnswer = QuizState.answers[question.id] || '';
            html += '<div class="tcp-text-answer">';
            html += '<textarea class="tcp-answer-textarea" placeholder="Deine Antwort...">' + escapeHtml(currentAnswer) + '</textarea>';
            html += '</div>';
        } else if (question.type === 'fill_blank') {
            // Lückentext - ersetze ___ durch Input-Felder
            let blankText = question.question || question.text_with_blanks || '';
            let blankIndex = 0;
            blankText = blankText.replace(/_{3,}|\[blank\]|\{blank\}/g, function() {
                const currentVal = QuizState.answers[question.id] && QuizState.answers[question.id][blankIndex] || '';
                const input = '<input type="text" class="tcp-blank-input" data-blank-index="' + blankIndex + '" value="' + escapeHtml(currentVal) + '" placeholder="...">';
                blankIndex++;
                return input;
            });
            html += '<div class="tcp-fill-blank-content">' + blankText + '</div>';
        } else if (question.type === 'matching') {
            // Zuordnungsfrage - Drag & Drop
            html += '<div class="tcp-matching-container">';
            html += '<div class="tcp-matching-instructions"><span class="dashicons dashicons-info-outline"></span> Ziehe die Elemente von rechts zu den passenden Elementen links.</div>';
            
            // Linke Spalte (feste Items)
            html += '<div class="tcp-matching-columns">';
            html += '<div class="tcp-matching-left">';
            if (question.left_items && question.left_items.length) {
                question.left_items.forEach(function(item, idx) {
                    const currentMatch = QuizState.answers[question.id] && QuizState.answers[question.id][idx];
                    const matchedText = currentMatch !== undefined && question.right_items[currentMatch] ? question.right_items[currentMatch] : '';
                    html += '<div class="tcp-matching-pair" data-left-index="' + idx + '">';
                    html += '<div class="tcp-matching-left-item">' + escapeHtml(item) + '</div>';
                    html += '<div class="tcp-matching-drop-zone' + (matchedText ? ' has-match' : '') + '" data-left-index="' + idx + '">';
                    if (matchedText) {
                        html += '<div class="tcp-matching-matched-item" data-right-index="' + currentMatch + '">' + escapeHtml(matchedText) + ' <button type="button" class="tcp-matching-remove">&times;</button></div>';
                    } else {
                        html += '<span class="tcp-drop-placeholder">Hier ablegen...</span>';
                    }
                    html += '</div>';
                    html += '</div>';
                });
            }
            html += '</div>';
            
            // Rechte Spalte (draggable Items)
            html += '<div class="tcp-matching-right">';
            html += '<div class="tcp-matching-right-label">Verfügbare Optionen:</div>';
            if (question.right_items && question.right_items.length) {
                // Shuffle right items für Randomisierung
                const shuffledRight = question.right_items.map((item, idx) => ({text: item, originalIndex: idx}));
                shuffledRight.sort(() => Math.random() - 0.5);
                
                shuffledRight.forEach(function(item) {
                    // Prüfe ob dieses Item bereits zugeordnet ist
                    const isUsed = QuizState.answers[question.id] && Object.values(QuizState.answers[question.id]).includes(item.originalIndex);
                    if (!isUsed) {
                        html += '<div class="tcp-matching-drag-item" draggable="true" data-right-index="' + item.originalIndex + '">';
                        html += escapeHtml(item.text);
                        html += '</div>';
                    }
                });
            }
            html += '</div>';
            html += '</div>';
            html += '</div>';
        } else if (question.type === 'ordering') {
            // Reihenfolge-Frage - Sortierbare Liste
            html += '<div class="tcp-ordering-container">';
            html += '<div class="tcp-ordering-instructions"><span class="dashicons dashicons-info-outline"></span> Ziehe die Elemente in die richtige Reihenfolge.</div>';
            html += '<div class="tcp-ordering-list">';
            
            if (question.items && question.items.length) {
                // Aktuelle Reihenfolge oder zufällige Reihenfolge
                let orderedItems;
                if (QuizState.answers[question.id] && QuizState.answers[question.id].length) {
                    // Benutze gespeicherte Reihenfolge
                    orderedItems = QuizState.answers[question.id].map(idx => ({text: question.items[idx], originalIndex: idx}));
                } else {
                    // Zufällige Reihenfolge beim ersten Laden
                    orderedItems = question.items.map((item, idx) => ({text: item, originalIndex: idx}));
                    orderedItems.sort(() => Math.random() - 0.5);
                    // Speichere initiale Reihenfolge
                    QuizState.answers[question.id] = orderedItems.map(item => item.originalIndex);
                }
                
                orderedItems.forEach(function(item, visualIdx) {
                    html += '<div class="tcp-ordering-item" draggable="true" data-original-index="' + item.originalIndex + '">';
                    html += '<span class="tcp-ordering-handle"><span class="dashicons dashicons-menu"></span></span>';
                    html += '<span class="tcp-ordering-number">' + (visualIdx + 1) + '.</span>';
                    html += '<span class="tcp-ordering-text">' + escapeHtml(item.text) + '</span>';
                    html += '</div>';
                });
            }
            html += '</div>';
            html += '</div>';
        }

        // Hint if available
        if (question.hint) {
            html += '<div class="tcp-question-hint">';
            html += '<span class="dashicons dashicons-lightbulb"></span> ';
            html += '<span class="tcp-hint-text">' + escapeHtml(question.hint) + '</span>';
            html += '</div>';
        }

        html += '</div>';

        $container.find('.tcp-question-container').html(html);

        // Update navigation
        updateNavigation($container, index, totalQuestions);
    }

    /**
     * Update Navigation Buttons
     */
    function updateNavigation($container, index, total) {
        const $prevBtn = $container.find('.tcp-prev-question');
        const $nextBtn = $container.find('.tcp-next-question');
        const $finishBtn = $container.find('.tcp-finish-quiz');

        // Previous button
        $prevBtn.prop('disabled', index === 0);

        // Next/Finish buttons
        if (index === total - 1) {
            $nextBtn.hide();
            $finishBtn.show();
        } else {
            $nextBtn.show();
            $finishBtn.hide();
        }
    }

    /**
     * Select Option
     */
    function selectOption($option) {
        const $container = $option.closest('.tcp-quiz-container');
        const $question = $option.closest('.tcp-quiz-question');
        const questionId = $question.data('question-id');
        const optionIndex = $option.data('option-index');
        const question = QuizState.questions[QuizState.currentIndex];

        // Prüfe ob Mehrfachauswahl erlaubt ist
        // Verwende allow_multiple vom Backend (sicherer als Frontend-Prüfung)
        const allowMultiple = question.allow_multiple === true || 
                             question.type === 'multiple_choice' && question.correct_count > 1;
        
        if (allowMultiple) {
            // Mehrfachauswahl
            $option.toggleClass('selected');
            // Store as array
            let selected = [];
            $question.find('.tcp-option-item.selected').each(function() {
                selected.push($(this).data('option-index'));
            });
            QuizState.answers[questionId] = selected;
        } else {
            // Einzelauswahl
            $question.find('.tcp-option-item').removeClass('selected');
            $option.addClass('selected');
            QuizState.answers[questionId] = optionIndex;
        }

        // Save answer via AJAX
        saveAnswer(questionId, QuizState.answers[questionId]);
    }

    /**
     * Save Answer
     */
    function saveAnswer(questionId, answer) {
        $.ajax({
            url: tcp_quiz.ajax_url,
            type: 'POST',
            data: {
                action: 'tcp_submit_answer',
                nonce: tcp_quiz.nonce,
                attempt_id: QuizState.attemptId,
                question_id: questionId,
                answer: JSON.stringify(answer)
            }
        });
    }

    /**
     * Navigate Question
     */
    function navigateQuestion(direction) {
        const newIndex = QuizState.currentIndex + direction;
        
        if (newIndex >= 0 && newIndex < QuizState.questions.length) {
            // Save text/fill-blank answers if present
            saveTextAnswer();
            saveFillBlankAnswers();
            
            showQuestion(null, newIndex);
        }
    }

    /**
     * Save Text Answer
     */
    function saveTextAnswer() {
        const $textarea = $('.tcp-answer-textarea');
        if ($textarea.length) {
            const questionId = $textarea.closest('.tcp-quiz-question').data('question-id');
            const answer = $textarea.val().trim();
            if (answer) {
                QuizState.answers[questionId] = answer;
                saveAnswer(questionId, answer);
            }
        }
    }

    /**
     * Save Fill-in-the-Blank Answers
     */
    function saveFillBlankAnswers() {
        const $blanks = $('.tcp-blank-input');
        if ($blanks.length) {
            const questionId = $blanks.first().closest('.tcp-quiz-question').data('question-id');
            const answers = [];
            $blanks.each(function() {
                answers.push($(this).val().trim());
            });
            if (answers.length > 0) {
                QuizState.answers[questionId] = answers;
                saveAnswer(questionId, answers);
            }
        }
    }

    /**
     * Finish Quiz
     */
    function finishQuiz() {
        // Save any text answer first
        saveTextAnswer();
        saveFillBlankAnswers();

        const $container = $('.tcp-quiz-container[data-quiz-id="' + QuizState.quizId + '"]');
        const $finishBtn = $container.find('.tcp-finish-quiz');
        
        $finishBtn.prop('disabled', true).html('<span class="dashicons dashicons-update spin"></span> Wird ausgewertet...');

        // Stop timer
        if (QuizState.timerInterval) {
            clearInterval(QuizState.timerInterval);
        }

        $.ajax({
            url: tcp_quiz.ajax_url,
            type: 'POST',
            timeout: 30000, // 30 Sekunden Timeout
            data: {
                action: 'tcp_finish_quiz',
                nonce: tcp_quiz.nonce,
                attempt_id: QuizState.attemptId,
                answers: JSON.stringify(QuizState.answers)
            },
            success: function(response) {
                if (response.success) {
                    showResults($container, response.data);
                } else {
                    showError($container, response.data.message || 'Fehler bei der Auswertung.');
                    resetFinishButton($finishBtn);
                }
            },
            error: function(xhr, status, error) {
                console.error('TCP Quiz finish error:', status, error);
                showError($container, 'Fehler bei der Auswertung. Bitte versuche es erneut.');
                resetFinishButton($finishBtn);
            }
        });
    }

    /**
     * Reset Finish Button
     */
    function resetFinishButton($btn) {
        $btn.prop('disabled', false).html(
            '<span class="dashicons dashicons-yes-alt"></span> Quiz abschließen'
        );
    }

    /**
     * Show Results
     */
    function showResults($container, data) {
        $container.find('.tcp-quiz-content').hide();
        
        // Handle pending review (Essay questions)
        if (data.pending_review) {
            let html = '<div class="tcp-quiz-results-inner">';
            html += '<div class="tcp-result-icon pending">';
            html += '<span class="dashicons dashicons-clock"></span>';
            html += '</div>';
            html += '<div class="tcp-quiz-score pending">' + data.score + '%</div>';
            html += '<div class="tcp-quiz-result-message">' + (data.pending_message || 'Dein Quiz enthält Essay-Fragen, die manuell bewertet werden müssen.') + '</div>';
            
            html += '<div class="tcp-result-stats">';
            html += '<div class="tcp-stat-item"><span class="tcp-stat-value">' + data.correct_count + '</span><span class="tcp-stat-label">Richtig</span></div>';
            html += '<div class="tcp-stat-item"><span class="tcp-stat-value">' + data.points_earned + '/' + data.points_total + '</span><span class="tcp-stat-label">Punkte (vorläufig)</span></div>';
            html += '<div class="tcp-stat-item"><span class="tcp-stat-value">' + data.total_questions + '</span><span class="tcp-stat-label">Fragen</span></div>';
            html += '</div>';
            
            html += '<div class="tcp-pending-notice">';
            html += '<span class="dashicons dashicons-editor-help"></span> ';
            html += 'Du erhältst eine Benachrichtigung, sobald alle Essay-Antworten bewertet wurden.';
            html += '</div>';
            
            html += '<div class="tcp-result-actions">';
            html += '<button class="tcp-btn tcp-btn-secondary tcp-close-results" onclick="location.reload()">Schließen</button>';
            html += '</div>';
            html += '</div>';
            
            $container.find('.tcp-quiz-results').html(html).show();
            return;
        }
        
        const passed = data.passed;
        const scoreClass = passed ? 'passed' : 'failed';
        const icon = passed ? 'awards' : 'warning';
        const message = passed 
            ? 'Herzlichen Glückwunsch! Du hast das Quiz bestanden!' 
            : 'Leider nicht bestanden. Versuche es erneut!';

        let html = '<div class="tcp-quiz-results-inner">';
        html += '<div class="tcp-result-icon ' + scoreClass + '">';
        html += '<span class="dashicons dashicons-' + icon + '"></span>';
        html += '</div>';
        html += '<div class="tcp-quiz-score ' + scoreClass + '">' + data.score + '%</div>';
        html += '<div class="tcp-quiz-result-message">' + message + '</div>';
        
        html += '<div class="tcp-result-stats">';
        html += '<div class="tcp-stat-item"><span class="tcp-stat-value">' + data.correct_count + '</span><span class="tcp-stat-label">Richtig</span></div>';
        html += '<div class="tcp-stat-item"><span class="tcp-stat-value">' + data.wrong_count + '</span><span class="tcp-stat-label">Falsch</span></div>';
        html += '<div class="tcp-stat-item"><span class="tcp-stat-value">' + data.total_questions + '</span><span class="tcp-stat-label">Fragen</span></div>';
        if (data.gamification_points && data.gamification_points > 0) {
            html += '<div class="tcp-stat-item tcp-stat-points"><span class="tcp-stat-value">+' + data.gamification_points + '</span><span class="tcp-stat-label">Punkte</span></div>';
        }
        html += '</div>';
        
        // Gamification: Punkte-Benachrichtigung bei Bestehen
        if (passed && data.gamification_points && data.gamification_points > 0) {
            html += '<div class="tcp-points-earned">';
            html += '<span class="dashicons dashicons-star-filled"></span> ';
            if (data.score >= 100) {
                html += 'Perfekt! Du hast <strong>' + data.gamification_points + ' Punkte</strong> und den <strong>Quiz-Meister</strong> Bonus erhalten!';
            } else {
                html += 'Du hast <strong>' + data.gamification_points + ' Punkte</strong> für das Bestehen erhalten!';
            }
            html += '</div>';
        }
        
        // Zertifikat-Hinweis bei Bestehen
        if (passed && data.certificate_generated) {
            html += '<div class="tcp-certificate-earned">';
            html += '<span class="dashicons dashicons-awards"></span> ';
            html += '<strong>Zertifikat erhalten!</strong> Du kannst dein Zertifikat im Dashboard herunterladen.';
            if (data.certificate_url) {
                html += ' <a href="' + data.certificate_url + '" class="tcp-btn tcp-btn-small tcp-btn-certificate" target="_blank">Jetzt ansehen</a>';
            }
            html += '</div>';
        }

        // Detaillierte Ergebnisse anzeigen (wenn aktiviert)
        if (data.detailed_results && Object.keys(data.detailed_results).length > 0) {
            html += '<div class="tcp-detailed-results">';
            html += '<h4><span class="dashicons dashicons-editor-ul"></span> Deine Antworten im Detail</h4>';
            
            let questionNum = 1;
            for (const questionId in data.detailed_results) {
                const result = data.detailed_results[questionId];
                const resultClass = result.is_correct ? 'correct' : 'incorrect';
                const resultIcon = result.is_correct ? 'yes-alt' : 'dismiss';
                
                html += '<div class="tcp-result-item ' + resultClass + '">';
                html += '<div class="tcp-result-header">';
                html += '<span class="tcp-result-num">Frage ' + questionNum + '</span>';
                html += '<span class="tcp-result-status"><span class="dashicons dashicons-' + resultIcon + '"></span> ' + (result.is_correct ? 'Richtig' : 'Falsch') + '</span>';
                html += '</div>';
                html += '<div class="tcp-result-question">' + escapeHtml(result.question) + '</div>';
                
                // Benutzerantwort
                html += '<div class="tcp-result-answer user">';
                html += '<strong>Deine Antwort:</strong> ' + formatAnswer(result.user_answer, result.type);
                html += '</div>';
                
                // Richtige Antwort (nur bei falschen Antworten)
                if (!result.is_correct && result.correct_answer !== undefined) {
                    html += '<div class="tcp-result-answer correct">';
                    html += '<strong>Richtige Antwort:</strong> ' + formatAnswer(result.correct_answer, result.type);
                    html += '</div>';
                }
                
                // Erklärung
                if (result.explanation) {
                    html += '<div class="tcp-result-explanation">';
                    html += '<span class="dashicons dashicons-lightbulb"></span> ' + escapeHtml(result.explanation);
                    html += '</div>';
                }
                
                html += '</div>';
                questionNum++;
            }
            html += '</div>';
        }

        html += '<div class="tcp-result-actions">';
        if (!passed && data.can_retry) {
            html += '<button class="tcp-btn tcp-btn-primary tcp-retry-quiz"><span class="dashicons dashicons-controls-repeat"></span> Erneut versuchen</button>';
        }
        html += '<button class="tcp-btn tcp-btn-secondary tcp-close-results" onclick="location.reload()">Schließen</button>';
        html += '</div>';
        html += '</div>';

        $container.find('.tcp-quiz-results').html(html).show();
    }

    /**
     * Format Answer for Display
     */
    function formatAnswer(answer, type) {
        if (answer === null || answer === undefined) {
            return '<em>Keine Antwort</em>';
        }
        
        if (Array.isArray(answer)) {
            return answer.map(function(a) { 
                return escapeHtml(String(a)); 
            }).join(', ');
        }
        
        if (typeof answer === 'boolean') {
            return answer ? 'Wahr' : 'Falsch';
        }
        
        if (type === 'true_false') {
            return answer === 0 || answer === '0' || answer === true ? 'Wahr' : 'Falsch';
        }
        
        return escapeHtml(String(answer));
    }

    /**
     * Retry Quiz
     */
    function retryQuiz($container) {
        // Reset state completely
        QuizState.answers = {};
        QuizState.currentIndex = 0;
        QuizState.attemptId = null;
        QuizState.questions = [];
        
        // Stop any running timer
        if (QuizState.timerInterval) {
            clearInterval(QuizState.timerInterval);
            QuizState.timerInterval = null;
        }
        
        // Hide all sections
        $container.find('.tcp-quiz-results').hide();
        $container.find('.tcp-quiz-content').hide();
        $container.find('.tcp-quiz-resume').hide();
        
        // Show start section with fresh button
        $container.find('.tcp-quiz-start').show().html(
            '<button class="tcp-btn tcp-btn-primary tcp-btn-large tcp-start-quiz">' +
            '<span class="dashicons dashicons-controls-play"></span> Quiz starten</button>'
        );
    }

    /**
     * Start Timer
     */
    function startTimer($container, seconds) {
        QuizState.remainingTime = seconds;
        
        const $timer = $container.find('.tcp-timer-value');
        if (!$timer.length) return;

        updateTimerDisplay($timer, seconds);

        QuizState.timerInterval = setInterval(function() {
            QuizState.remainingTime--;
            updateTimerDisplay($timer, QuizState.remainingTime);

            if (QuizState.remainingTime <= 0) {
                clearInterval(QuizState.timerInterval);
                finishQuiz(); // Auto-submit when time runs out
            }

            // Warning at 1 minute
            if (QuizState.remainingTime === 60) {
                $timer.closest('.tcp-quiz-timer').addClass('warning');
            }
        }, 1000);
    }

    /**
     * Update Timer Display
     */
    function updateTimerDisplay($timer, seconds) {
        const mins = Math.floor(seconds / 60);
        const secs = seconds % 60;
        $timer.text(String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0'));
    }

    /**
     * Show Error
     */
    function showError($container, message) {
        const html = '<div class="tcp-quiz-error"><span class="dashicons dashicons-warning"></span> ' + escapeHtml(message) + '</div>';
        $container.find('.tcp-quiz-start').html(html);
    }

    /**
     * Escape HTML
     */
    function escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    // Initialize on document ready
    $(document).ready(function() {
        initQuiz();
    });

})(jQuery);

// Add loading spinner animation
const quizStyles = document.createElement('style');
quizStyles.textContent = `
    .tcp-quiz-loading {
        text-align: center;
        padding: 32px;
        color: #6b7280;
    }
    .tcp-quiz-loading .dashicons.spin {
        animation: tcp-spin 1s linear infinite;
    }
    @keyframes tcp-spin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }
    .tcp-quiz-error {
        text-align: center;
        padding: 24px;
        color: #dc2626;
        background: #fef2f2;
        border-radius: 8px;
    }
    .tcp-question-number {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #6b7280;
        margin-bottom: 8px;
    }
    .tcp-option-marker {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 28px;
        height: 28px;
        background: #e5e7eb;
        border-radius: 50%;
        font-weight: 600;
        font-size: 12px;
        color: #374151;
        flex-shrink: 0;
    }
    .tcp-option-item.selected .tcp-option-marker {
        background: #6366f1;
        color: #ffffff;
    }
    .tcp-text-answer {
        margin-top: 16px;
    }
    .tcp-answer-textarea {
        width: 100%;
        min-height: 120px;
        padding: 16px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        font-size: 15px;
        resize: vertical;
        transition: border-color 0.2s;
    }
    .tcp-answer-textarea:focus {
        outline: none;
        border-color: #6366f1;
    }
    .tcp-question-hint {
        margin-top: 16px;
        padding: 12px 16px;
        background: #fffbeb;
        border-radius: 8px;
        color: #92400e;
        font-size: 14px;
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .tcp-quiz-results-inner {
        text-align: center;
        padding: 32px;
    }
    .tcp-result-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 16px;
    }
    .tcp-result-icon.passed {
        background: #ecfdf5;
        color: #10b981;
    }
    .tcp-result-icon.failed {
        background: #fef2f2;
        color: #ef4444;
    }
    .tcp-result-icon .dashicons {
        font-size: 40px;
        width: 40px;
        height: 40px;
    }
    .tcp-result-stats {
        display: flex;
        justify-content: center;
        gap: 32px;
        margin: 24px 0;
        padding: 20px;
        background: #f9fafb;
        border-radius: 12px;
    }
    .tcp-stat-item {
        text-align: center;
    }
    .tcp-stat-value {
        display: block;
        font-size: 28px;
        font-weight: 700;
        color: #111827;
    }
    .tcp-stat-label {
        font-size: 13px;
        color: #6b7280;
    }
    .tcp-result-actions {
        display: flex;
        gap: 12px;
        justify-content: center;
        margin-top: 24px;
    }
    .tcp-quiz-timer.warning {
        background: #fee2e2;
        color: #dc2626;
        animation: tcp-pulse 1s infinite;
    }
    @keyframes tcp-pulse {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.7; }
    }
`;
document.head.appendChild(quizStyles);
