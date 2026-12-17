<?php

namespace App\Notifications;

use App\Models\CourseSectionsContent;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AssignmentMissed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public CourseSectionsContent $assignment)
    {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'broadcast', 'database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("You missed {$this->assignment->content_name}")
            ->greeting("Hi {$notifiable->first_name},")
            ->line($this->body())
            ->line('Your instructor can still change this grade.')
            ->action('See your grades', $this->url())
            ->markdown('notifications::email', [
                'eyebrow' => 'Assignment',
                'accent' => 'grey',
                'details' => [
                    'Assignment' => $this->assignment->content_name,
                    'Course' => $this->assignment->courseSection->course->name,
                    'Was due' => $this->assignment->due_at->format('M j \a\t g:i A'),
                    'Grade' => '0%',
                ],
            ]);
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(User $notifiable): array
    {
        return [
            'title' => 'Assignment missed',
            'body' => $this->body(),
            'url' => $this->url(),
            'icon' => 'fa-calendar-xmark',
            'course_id' => $this->assignment->courseSection->course_id,
            'content_id' => $this->assignment->id,
        ];
    }

    private function body(): string
    {
        $course = $this->assignment->courseSection->course;

        return "{$this->assignment->content_name} in {$course->name} was due {$this->assignment->due_at->format('M j \a\t g:i A')} and nothing was submitted, so it's been graded 0.";
    }

    private function url(): string
    {
        return route('course.grades', $this->assignment->courseSection->course_id);
    }
}
