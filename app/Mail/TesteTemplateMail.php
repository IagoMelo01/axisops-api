<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class TesteTemplateMail extends Mailable
{
    public $titulo;
    public $mensagem;
    public $url;
    public $textoBotao;

    public function __construct($titulo, $mensagem, $url = null, $textoBotao = null)
    {
        $this->titulo = $titulo;
        $this->mensagem = $mensagem;
        $this->url = $url;
        $this->textoBotao = $textoBotao;
    }

    public function build()
    {
        return $this->subject($this->titulo)
            ->view('emails.teste-template')
            ->with([
                'titulo' => $this->titulo,
                'mensagem' => $this->mensagem,
                'url' => $this->url,
                'textoBotao' => $this->textoBotao,
            ]);
    }
}
